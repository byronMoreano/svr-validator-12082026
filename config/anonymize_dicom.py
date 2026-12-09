#!/usr/bin/env python3

from __future__ import annotations

import argparse
import json
import os
import sys
from pathlib import Path
from typing import Any

try:
    import pydicom
    from pydicom.dataset import Dataset
    from pydicom.multival import MultiValue
    from pydicom.uid import generate_uid
except Exception as exc:  # pragma: no cover
    print(
        "Falta pydicom. Instale dependencias con: "
        "python -m pip install -r scripts/medical-imaging/requirements.txt\n"
        f"Detalle: {exc}",
        file=sys.stderr,
    )
    raise SystemExit(2)


FREE_TEXT_VRS = {"LO", "LT", "PN", "SH", "ST", "UC", "UR", "UT"}
DATE_TIME_VRS = {"DA", "DT", "TM"}

# UIDs de clase/sintaxis no identifican al paciente y deben conservarse para
# que el archivo continúe siendo interpretable.
PRESERVE_UID_KEYWORDS = {
    "SOPClassUID",
    "MediaStorageSOPClassUID",
    "TransferSyntaxUID",
    "ReferencedSOPClassUID",
    "CodingSchemeUID",
}

SAFE_TEXT_KEYWORDS = {
    "DeidentificationMethod",
}

SAFE_PATIENT_KEYWORDS = {
    "PatientPosition",
    "PatientIdentityRemoved",
}

IDENTIFYING_PREFIXES = (
    "Patient",
    "Referring",
    "Requesting",
    "Performing",
    "Physician",
    "Operators",
    "Institution",
    "Issuer",
    "Accession",
    "Admission",
    "Admitting",
    "Consulting",
    "ResponsiblePerson",
    "Person",
)

IDENTIFYING_KEYWORDS = {
    "StudyID",
    "ClinicalTrialSponsorName",
    "ClinicalTrialProtocolID",
    "ClinicalTrialProtocolName",
    "ClinicalTrialSiteID",
    "ClinicalTrialSiteName",
    "ClinicalTrialSubjectID",
    "ClinicalTrialSubjectReadingID",
    "ClinicalTrialTimePointID",
    "ClinicalTrialTimePointDescription",
    "DeviceSerialNumber",
    "StationName",
    "ProtocolName",
    "StudyDescription",
    "SeriesDescription",
    "ImageComments",
    "AcquisitionComments",
    "DerivationDescription",
    "PerformedProcedureStepDescription",
    "RequestedProcedureDescription",
    "ScheduledProcedureStepDescription",
    "ReasonForTheRequestedProcedure",
    "AdditionalPatientHistory",
    "MedicalAlerts",
    "Allergies",
    "Occupation",
    "CountryOfResidence",
    "RegionOfResidence",
    "MilitaryRank",
    "BranchOfService",
    "PatientComments",
    "StudyComments",
    "ImageComments",
}


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Anonimización automática DICOM para SVR Validador."
    )
    parser.add_argument("--input-dir", required=True)
    parser.add_argument("--output-dir", required=True)
    parser.add_argument("--report", required=True)
    parser.add_argument("--reject-burned-in", action="store_true")
    parser.add_argument(
        "--reject-recognizable-visual-features",
        action="store_true",
    )
    return parser.parse_args()


def normalize_text(value: Any) -> str:
    if value is None:
        return ""
    return str(value).strip().upper()


def should_remove_keyword(keyword: str) -> bool:
    if not keyword:
        return False

    if keyword in SAFE_PATIENT_KEYWORDS:
        return False

    if keyword in IDENTIFYING_KEYWORDS:
        return True

    return keyword.startswith(IDENTIFYING_PREFIXES)


def map_uid_value(value: Any, uid_map: dict[str, str]) -> Any:
    def one(item: Any) -> str:
        text = str(item).strip()
        if not text:
            return text
        if text not in uid_map:
            uid_map[text] = generate_uid()
        return uid_map[text]

    if isinstance(value, (MultiValue, list, tuple)):
        return [one(item) for item in value]

    return one(value)


def scrub_dataset(ds: Dataset, uid_map: dict[str, str], stats: dict[str, int]) -> None:
    # Elimina tags privados de forma recursiva.
    ds.remove_private_tags()

    for tag in list(ds.keys()):
        elem = ds[tag]
        keyword = elem.keyword or ""

        # Curves y overlays históricos pueden contener anotaciones o PHI.
        if 0x5000 <= tag.group <= 0x50FF or 0x6000 <= tag.group <= 0x60FF:
            del ds[tag]
            stats["removed_element_count"] += 1
            continue

        if elem.VR == "SQ":
            for item in elem.value or []:
                if isinstance(item, Dataset):
                    scrub_dataset(item, uid_map, stats)
            continue

        if should_remove_keyword(keyword):
            del ds[tag]
            stats["removed_element_count"] += 1
            continue

        if elem.VR in DATE_TIME_VRS:
            del ds[tag]
            stats["removed_element_count"] += 1
            continue

        if elem.VR in FREE_TEXT_VRS and keyword not in SAFE_TEXT_KEYWORDS:
            del ds[tag]
            stats["removed_element_count"] += 1
            continue

        if elem.VR == "UI":
            if keyword in PRESERVE_UID_KEYWORDS or keyword.endswith("ClassUID"):
                continue

            elem.value = map_uid_value(elem.value, uid_map)
            stats["replaced_uid_count"] += 1


def scrub_file_meta(ds: Dataset) -> None:
    file_meta = ds.file_meta

    allowed_keywords = {
        "FileMetaInformationVersion",
        "MediaStorageSOPClassUID",
        "MediaStorageSOPInstanceUID",
        "TransferSyntaxUID",
        "ImplementationClassUID",
        "ImplementationVersionName",
    }

    for tag in list(file_meta.keys()):
        elem = file_meta[tag]
        keyword = elem.keyword or ""
        if keyword not in allowed_keywords:
            del file_meta[tag]

    file_meta.ImplementationClassUID = generate_uid()
    file_meta.ImplementationVersionName = "SVR_ANON"


def verify_dataset(ds: Dataset) -> list[str]:
    problems: list[str] = []

    def inspect(dataset: Dataset) -> None:
        for elem in dataset:
            keyword = elem.keyword or ""

            if elem.tag.is_private:
                problems.append(f"private:{elem.tag}")

            if 0x5000 <= elem.tag.group <= 0x50FF or 0x6000 <= elem.tag.group <= 0x60FF:
                problems.append(f"overlay_or_curve:{elem.tag}")

            if should_remove_keyword(keyword):
                problems.append(f"identifying_keyword:{keyword or elem.tag}")

            if elem.VR in DATE_TIME_VRS:
                problems.append(f"date_time:{keyword or elem.tag}")

            if elem.VR in FREE_TEXT_VRS and keyword not in SAFE_TEXT_KEYWORDS:
                problems.append(f"free_text:{keyword or elem.tag}")

            if elem.VR == "SQ":
                for item in elem.value or []:
                    if isinstance(item, Dataset):
                        inspect(item)

    inspect(ds)
    return problems


def process_file(
    source: Path,
    destination: Path,
    uid_map: dict[str, str],
    reject_burned_in: bool,
    reject_recognizable: bool,
) -> dict[str, Any]:
    try:
        ds = pydicom.dcmread(str(source), force=True)
    except Exception as exc:
        raise RuntimeError(f"DICOM inválido: {source.name}: {exc}") from exc

    if not hasattr(ds, "SOPClassUID") and "MediaStorageSOPClassUID" not in ds.file_meta:
        raise RuntimeError(f"El archivo no contiene una SOP Class DICOM válida: {source.name}")

    burned_in = normalize_text(ds.get("BurnedInAnnotation", "")) or "UNKNOWN"
    recognizable = normalize_text(ds.get("RecognizableVisualFeatures", "")) or "UNKNOWN"

    if reject_burned_in and burned_in == "YES":
        raise RuntimeError(
            f"DICOM rechazado: BurnedInAnnotation=YES ({source.name}). "
            "La información incrustada en píxeles no puede eliminarse de forma fiable automáticamente."
        )

    if reject_recognizable and recognizable == "YES":
        raise RuntimeError(
            f"DICOM rechazado: RecognizableVisualFeatures=YES ({source.name})."
        )

    stats = {
        "removed_element_count": 0,
        "replaced_uid_count": 0,
    }

    scrub_dataset(ds, uid_map, stats)
    scrub_file_meta(ds)

    # Marcadores explícitos de de-identificación.
    ds.PatientIdentityRemoved = "YES"
    ds.DeidentificationMethod = "SVR automatic metadata de-identification"

    # Sincroniza los UIDs esenciales de instancia después del mapeo.
    sop_instance_uid = str(ds.get("SOPInstanceUID", "")).strip()
    study_instance_uid = str(ds.get("StudyInstanceUID", "")).strip()
    series_instance_uid = str(ds.get("SeriesInstanceUID", "")).strip()

    if not sop_instance_uid:
        sop_instance_uid = generate_uid()
        ds.SOPInstanceUID = sop_instance_uid

    if not study_instance_uid:
        study_instance_uid = generate_uid()
        ds.StudyInstanceUID = study_instance_uid

    if not series_instance_uid:
        series_instance_uid = generate_uid()
        ds.SeriesInstanceUID = series_instance_uid

    if "MediaStorageSOPInstanceUID" in ds.file_meta:
        ds.file_meta.MediaStorageSOPInstanceUID = sop_instance_uid

    problems = verify_dataset(ds)

    if problems:
        preview = ", ".join(problems[:12])
        raise RuntimeError(
            "La verificación posterior detectó metadatos potencialmente identificativos: "
            + preview
        )

    destination.parent.mkdir(parents=True, exist_ok=True)
    ds.save_as(str(destination), write_like_original=False)

    # Verificación de reapertura: evita almacenar salidas truncadas/corruptas.
    check = pydicom.dcmread(str(destination), force=True, stop_before_pixels=False)
    problems_after_write = verify_dataset(check)

    if problems_after_write:
        raise RuntimeError(
            "El DICOM escrito no superó la verificación final de anonimización."
        )

    modality = str(check.get("Modality", "")).strip() or None

    frame_count = 1
    try:
        frame_count = int(check.get("NumberOfFrames", 1) or 1)
    except Exception:
        frame_count = 1

    pixel_phi_status = "not_indicated"
    if burned_in == "NO" and recognizable != "YES":
        pixel_phi_status = "dicom_declares_no_burned_in_annotation"
    elif burned_in == "UNKNOWN":
        pixel_phi_status = "unknown_no_ocr_performed"

    return {
        "output_file": destination.name,
        "modality": modality,
        "frame_count": frame_count,
        "study_instance_uid": str(check.get("StudyInstanceUID", "")) or None,
        "series_instance_uid": str(check.get("SeriesInstanceUID", "")) or None,
        "sop_instance_uid": str(check.get("SOPInstanceUID", "")) or None,
        "burned_in_annotation": burned_in,
        "recognizable_visual_features": recognizable,
        "pixel_phi_status": pixel_phi_status,
        "removed_element_count": stats["removed_element_count"],
        "replaced_uid_count": stats["replaced_uid_count"],
    }


def main() -> int:
    args = parse_args()
    input_dir = Path(args.input_dir)
    output_dir = Path(args.output_dir)
    report_path = Path(args.report)

    if not input_dir.is_dir():
        print("El directorio de entrada DICOM no existe.", file=sys.stderr)
        return 2

    files = sorted(path for path in input_dir.iterdir() if path.is_file())

    if not files:
        print("No se recibieron archivos DICOM.", file=sys.stderr)
        return 2

    output_dir.mkdir(parents=True, exist_ok=True)

    uid_map: dict[str, str] = {}
    report_files: list[dict[str, Any]] = []

    try:
        for index, source in enumerate(files, start=1):
            destination = output_dir / f"{index:06d}.dcm"
            report_files.append(
                process_file(
                    source,
                    destination,
                    uid_map,
                    args.reject_burned_in,
                    args.reject_recognizable_visual_features,
                )
            )
    except Exception as exc:
        print(str(exc), file=sys.stderr)
        return 3

    report = {
        "automatic_anonymization": True,
        "private_tags_removed": True,
        "uids_regenerated": True,
        "dates_times_removed": True,
        "free_text_removed": True,
        "files": report_files,
    }

    report_path.parent.mkdir(parents=True, exist_ok=True)
    report_path.write_text(
        json.dumps(report, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
