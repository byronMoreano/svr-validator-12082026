const CORNERSTONE_VERSION = '5.8.2';

let librariesPromise = null;
let toolsRegistered = false;

function cdn(packageName, version = CORNERSTONE_VERSION) {
    return `https://cdn.jsdelivr.net/npm/${packageName}@${version}/+esm`;
}

async function loadLibraries() {
    if (librariesPromise) {
        return librariesPromise;
    }

    librariesPromise = (async () => {
        const [core, dicomLoader, tools, nifti] = await Promise.all([
            import(cdn('@cornerstonejs/core')),
            import(cdn('@cornerstonejs/dicom-image-loader')),
            import(cdn('@cornerstonejs/tools')),
            import(cdn('@cornerstonejs/nifti-volume-loader')),
        ]);

        await core.init();
        await dicomLoader.init({
            maxWebWorkers: Math.max(
                1,
                Math.min(navigator.hardwareConcurrency || 2, 4)
            ),
        });
        await tools.init();
        nifti.init();

        core.imageLoader.registerImageLoader(
            'nifti',
            nifti.cornerstoneNiftiImageLoader
        );

        if (!toolsRegistered) {
            [
                tools.WindowLevelTool,
                tools.PanTool,
                tools.ZoomTool,
                tools.StackScrollMouseWheelTool,
                tools.LengthTool,
            ].forEach((ToolClass) => {
                try {
                    tools.addTool(ToolClass);
                } catch (_) {
                    // Ya registrado por otro visor de la página.
                }
            });

            toolsRegistered = true;
        }

        return { core, dicomLoader, tools, nifti };
    })();

    return librariesPromise;
}

function parseUrls(root) {
    try {
        const parsed = JSON.parse(root.dataset.urls || '[]');
        return Array.isArray(parsed) ? parsed.filter(Boolean) : [];
    } catch (_) {
        return [];
    }
}

function setStatus(root, text) {
    const node = root.querySelector('[data-viewer-status]');
    if (node) node.textContent = text || '';
}

function renderError(root, error) {
    const stage = root.querySelector('[data-viewer-stage]');
    if (!stage) return;

    stage.className = 'medical-viewer-stage';
    stage.innerHTML = '';

    const box = document.createElement('div');
    box.className = 'medical-viewer-error';
    box.textContent = `No se pudo visualizar el estudio: ${error?.message || error}`;
    stage.appendChild(box);

    setStatus(root, 'El archivo permanece disponible; revise consola/configuración del visor.');
}

function createViewportElement() {
    const element = document.createElement('div');
    element.className = 'medical-viewer-viewport';
    element.tabIndex = 0;
    element.oncontextmenu = (event) => event.preventDefault();
    return element;
}

function activateTool(toolGroup, tools, toolName) {
    const names = [
        tools.WindowLevelTool.toolName,
        tools.PanTool.toolName,
        tools.ZoomTool.toolName,
        tools.LengthTool.toolName,
    ];

    names.forEach((name) => {
        try {
            toolGroup.setToolPassive(name);
        } catch (_) {}
    });

    toolGroup.setToolActive(toolName, {
        bindings: [
            {
                mouseButton: tools.Enums.MouseBindings.Primary,
            },
        ],
    });
}

function configureToolGroup(root, renderingEngine, viewportIds, libraries) {
    const { tools } = libraries;
    const groupId = `tg-${root.dataset.viewerId}-${Math.random().toString(36).slice(2)}`;
    const toolGroup = tools.ToolGroupManager.createToolGroup(groupId);

    [
        tools.WindowLevelTool.toolName,
        tools.PanTool.toolName,
        tools.ZoomTool.toolName,
        tools.StackScrollMouseWheelTool.toolName,
        tools.LengthTool.toolName,
    ].forEach((name) => toolGroup.addTool(name));

    viewportIds.forEach((viewportId) => {
        toolGroup.addViewport(viewportId, renderingEngine.id);
    });

    activateTool(toolGroup, tools, tools.WindowLevelTool.toolName);

    toolGroup.setToolActive(tools.PanTool.toolName, {
        bindings: [
            {
                mouseButton: tools.Enums.MouseBindings.Auxiliary,
            },
        ],
    });

    toolGroup.setToolActive(tools.ZoomTool.toolName, {
        bindings: [
            {
                mouseButton: tools.Enums.MouseBindings.Secondary,
            },
        ],
    });

    toolGroup.setToolActive(tools.StackScrollMouseWheelTool.toolName);

    const buttons = root.querySelectorAll('[data-viewer-tool]');

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const requested = button.dataset.viewerTool;
            const map = {
                WindowLevel: tools.WindowLevelTool.toolName,
                Pan: tools.PanTool.toolName,
                Zoom: tools.ZoomTool.toolName,
                Length: tools.LengthTool.toolName,
            };

            const toolName = map[requested];
            if (!toolName) return;

            activateTool(toolGroup, tools, toolName);

            buttons.forEach((item) => item.setAttribute('aria-pressed', 'false'));
            button.setAttribute('aria-pressed', 'true');
        });
    });

    const first = root.querySelector('[data-viewer-tool="WindowLevel"]');
    if (first) first.setAttribute('aria-pressed', 'true');

    const reset = root.querySelector('[data-viewer-reset]');
    if (reset) {
        reset.addEventListener('click', () => {
            viewportIds.forEach((id) => {
                const viewport = renderingEngine.getViewport(id);
                if (!viewport) return;

                if (typeof viewport.resetCamera === 'function') {
                    viewport.resetCamera();
                }

                if (typeof viewport.resetProperties === 'function') {
                    viewport.resetProperties();
                }

                viewport.render();
            });
        });
    }

    return toolGroup;
}

async function renderDicomStack(root, urls, libraries) {
    const { core } = libraries;
    const stage = root.querySelector('[data-viewer-stage]');
    const viewerId = root.dataset.viewerId;

    stage.className = 'medical-viewer-stage';
    stage.innerHTML = '';

    const element = createViewportElement();
    stage.appendChild(element);

    const renderingEngine = new core.RenderingEngine(`re-${viewerId}-stack`);
    const viewportId = `${viewerId}-stack`;

    renderingEngine.enableElement({
        viewportId,
        type: core.Enums.ViewportType.STACK,
        element,
    });

    const viewport = renderingEngine.getViewport(viewportId);
    const imageIds = urls.map((url) => `wadouri:${url}`);

    await viewport.setStack(imageIds);
    viewport.render();

    configureToolGroup(root, renderingEngine, [viewportId], libraries);
    setStatus(root, `${imageIds.length} objeto(s) DICOM · rueda: desplazamiento de cortes`);
}

async function renderDicomMpr(root, urls, libraries) {
    const { core } = libraries;
    const stage = root.querySelector('[data-viewer-stage]');
    const viewerId = root.dataset.viewerId;
    const imageIds = urls.map((url) => `wadouri:${url}`);

    // Para construir el volumen, Cornerstone necesita metadatos de las instancias.
    await Promise.all(
        imageIds.map((id) => core.imageLoader.loadAndCacheImage(id))
    );

    const volumeId = `cornerstoneStreamingImageVolume:${viewerId}`;
    const volume = await core.volumeLoader.createAndCacheVolume(
        volumeId,
        { imageIds }
    );

    stage.className = 'medical-viewer-stage mpr';
    stage.innerHTML = '';

    const orientations = [
        ['axial', core.Enums.OrientationAxis.AXIAL],
        ['sagittal', core.Enums.OrientationAxis.SAGITTAL],
        ['coronal', core.Enums.OrientationAxis.CORONAL],
    ];

    const renderingEngine = new core.RenderingEngine(`re-${viewerId}-mpr`);
    const viewportInputs = [];
    const viewportIds = [];

    orientations.forEach(([name, orientation]) => {
        const element = createViewportElement();
        stage.appendChild(element);

        const viewportId = `${viewerId}-${name}`;
        viewportIds.push(viewportId);
        viewportInputs.push({
            viewportId,
            element,
            type: core.Enums.ViewportType.ORTHOGRAPHIC,
            defaultOptions: { orientation },
        });
    });

    renderingEngine.setViewports(viewportInputs);
    await volume.load();
    await core.setVolumesForViewports(
        renderingEngine,
        [{ volumeId }],
        viewportIds
    );
    renderingEngine.renderViewports(viewportIds);

    configureToolGroup(root, renderingEngine, viewportIds, libraries);
    setStatus(root, `MPR axial · sagital · coronal · ${imageIds.length} cortes`);
}

async function renderNifti(root, url, libraries) {
    const { core, nifti } = libraries;
    const stage = root.querySelector('[data-viewer-stage]');
    const viewerId = root.dataset.viewerId;

    const imageIds = await nifti.createNiftiImageIdsAndCacheMetadata({
        url,
    });

    const volumeId = `cornerstoneStreamingImageVolume:${viewerId}-nifti`;
    const volume = await core.volumeLoader.createAndCacheVolume(
        volumeId,
        { imageIds }
    );

    stage.className = 'medical-viewer-stage mpr';
    stage.innerHTML = '';

    const orientations = [
        ['axial', core.Enums.OrientationAxis.AXIAL],
        ['sagittal', core.Enums.OrientationAxis.SAGITTAL],
        ['coronal', core.Enums.OrientationAxis.CORONAL],
    ];

    const renderingEngine = new core.RenderingEngine(`re-${viewerId}-nifti`);
    const viewportInputs = [];
    const viewportIds = [];

    orientations.forEach(([name, orientation]) => {
        const element = createViewportElement();
        stage.appendChild(element);
        const viewportId = `${viewerId}-${name}`;
        viewportIds.push(viewportId);
        viewportInputs.push({
            viewportId,
            element,
            type: core.Enums.ViewportType.ORTHOGRAPHIC,
            defaultOptions: { orientation },
        });
    });

    renderingEngine.setViewports(viewportInputs);
    await volume.load();
    await core.setVolumesForViewports(
        renderingEngine,
        [{ volumeId }],
        viewportIds
    );
    renderingEngine.renderViewports(viewportIds);

    configureToolGroup(root, renderingEngine, viewportIds, libraries);
    setStatus(root, `NIfTI · MPR axial · sagital · coronal · ${imageIds.length} cortes`);
}

async function initializeViewer(root) {
    if (root.dataset.initialized === '1') return;
    root.dataset.initialized = '1';

    const urls = parseUrls(root);
    if (urls.length === 0) {
        renderError(root, new Error('No hay archivos asociados al visor.'));
        return;
    }

    try {
        const libraries = await loadLibraries();
        const kind = root.dataset.medicalViewer;

        if (kind === 'dicom') {
            if (urls.length >= 3) {
                try {
                    await renderDicomMpr(root, urls, libraries);
                } catch (mprError) {
                    console.warn('MPR no disponible; se usa stack.', mprError);
                    await renderDicomStack(root, urls, libraries);
                }
            } else {
                await renderDicomStack(root, urls, libraries);
            }
            return;
        }

        if (kind === 'nifti') {
            await renderNifti(root, urls[0], libraries);
            return;
        }

        throw new Error(`Tipo de visor no soportado: ${kind}`);
    } catch (error) {
        console.error(error);
        renderError(root, error);
    }
}

function boot() {
    document
        .querySelectorAll('[data-medical-viewer]')
        .forEach((root) => initializeViewer(root));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
