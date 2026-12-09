#!/usr/bin/env python3

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

try:
    import nibabel as nib
    import numpy as np
except Exception as exc:  # pragma: no cover
    print(
        "Falta nibabel/numpy. Instale dependencias con: "
        "python -m pip install -r scripts/medical-imaging/requirements.txt\n"
        f"Detalle: {exc}",
        file=sys.stderr,
    )
    raise SystemExit(2)


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Anonimización automática NIfTI para SVR Validador."
    )
    parser.add_argument("--input", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument("--report", required=True)
    return parser.parse_args()


def clear_field(header, name: str) -> bool:
    names = getattr(header.structarr.dtype, "names", None) or ()
    if name not in names:
        return False

    field = header[name]
    try:
        if getattr(field, "dtype", None) is not None and field.dtype.kind in {"S", "U"}:
            header[name] = b"" if field.dtype.kind == "S" else ""
        else:
            header[name] = 0
        return True
    except Exception:
        return False


def main() -> int:
    args = parse_args()
    source = Path(args.input)
    output = Path(args.output)
    report = Path(args.report)

    try:
        img = nib.load(str(source))
    except Exception as exc:
        print(f"NIfTI inválido: {exc}", file=sys.stderr)
        return 3

    header = img.header.copy()
    cleared = []

    # Campos de texto que pueden contener nombres, IDs, software o descripciones.
    for field in (
        "descrip",
        "aux_file",
        "intent_name",
        "db_name",
        "data_type",
    ):
        if clear_field(header, field):
            cleared.append(field)

    extensions_removed = 0
    if hasattr(header, "extensions"):
        try:
            extensions_removed = len(header.extensions)
            header.extensions.clear()
        except Exception:
            pass

    # Reconstruye la imagen usando solo voxel data, affine y cabecera sanitizada.
    image_class = img.__class__
    try:
        sanitized = image_class(
            img.dataobj,
            img.affine,
            header=header,
            extra={},
        )
    except TypeError:
        sanitized = image_class(
            img.dataobj,
            img.affine,
            header=header,
        )

    output.parent.mkdir(parents=True, exist_ok=True)

    try:
        nib.save(sanitized, str(output))
        check = nib.load(str(output))
    except Exception as exc:
        print(f"No fue posible reescribir/verificar NIfTI: {exc}", file=sys.stderr)
        return 4

    # Verificación explícita de campos sanitizados.
    for field in cleared:
        value = check.header[field]
        if hasattr(value, "tobytes"):
            raw = value.tobytes().strip(b"\x00 ")
            if raw:
                print(f"Verificación falló: campo {field} no quedó vacío.", file=sys.stderr)
                return 5

    remaining_extensions = 0
    if hasattr(check.header, "extensions"):
        try:
            remaining_extensions = len(check.header.extensions)
        except Exception:
            remaining_extensions = 0

    if remaining_extensions:
        print("Verificación falló: permanecen extensiones NIfTI.", file=sys.stderr)
        return 5

    shape = [int(v) for v in check.shape]
    dtype = str(check.get_data_dtype())

    report_payload = {
        "automatic_anonymization": True,
        "header_text_fields_cleared": cleared,
        "extensions_removed_count": extensions_removed,
        "remaining_extensions": remaining_extensions,
        "shape": shape,
        "dtype": dtype,
    }

    report.parent.mkdir(parents=True, exist_ok=True)
    report.write_text(
        json.dumps(report_payload, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
