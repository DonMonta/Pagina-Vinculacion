import { jsPDF } from 'jspdf';
import autoTable from 'jspdf-autotable';

const MARGENES = {
    portrait: { top: 36, right: 14, bottom: 20, left: 14 },
    landscape: { top: 32, right: 12, bottom: 18, left: 12 },
};

const fmtFecha = (fecha) => {
    if (!fecha) return '';
    const str = String(fecha).trim();
    if (/^\d{2}\/\d{2}\/\d{4}/.test(str)) return str.slice(0, 10);
    const soloFecha = str.split('T')[0].split(' ')[0];
    const partes = soloFecha.split('-');
    if (partes.length === 3) return `${partes[2]}/${partes[1]}/${partes[0]}`;
    return str;
};

const fmtMoneda = (val) => {
    if (val === null || val === undefined || val === '') return '';
    return `$${Number(val || 0).toFixed(2)}`;
};

const textoSeguro = (val, fallback = '') => {
    if (val === null || val === undefined) return fallback;
    const t = String(val).trim();
    return t !== '' ? t : fallback;
};

const toIsoDate = (fecha) => {
    if (!fecha) return null;
    const str = String(fecha).trim();
    if (/^\d{4}-\d{2}-\d{2}/.test(str)) return str.slice(0, 10);
    if (/^\d{2}\/\d{2}\/\d{4}/.test(str)) {
        const [d, m, y] = str.slice(0, 10).split('/');
        return `${y}-${m}-${d}`;
    }
    return null;
};

const minFecha = (fechas) => {
    const validas = fechas.map(toIsoDate).filter(Boolean).sort();
    return validas.length ? fmtFecha(validas[0]) : '';
};

const maxFecha = (fechas) => {
    const validas = fechas.map(toIsoDate).filter(Boolean).sort();
    return validas.length ? fmtFecha(validas[validas.length - 1]) : '';
};

/**
 * Agrupa seguimiento plano en jerarquía:
 * Objetivo (totales y rangos) -> Actividad (negrita) -> Subactividad (siglas 1.1.1)
 */
function agruparSeguimientoPorObjetivo(seguimiento) {
    const objetivosMap = new Map();

    seguimiento.forEach((item) => {
        const objKey = item.id_obj_proy ? `OBJ_${item.id_obj_proy}` : 'OBJ_GENERAL';
        if (!objetivosMap.has(objKey)) {
            objetivosMap.set(objKey, {
                id_obj_proy: item.id_obj_proy,
                detalle: item.objetivo_detalle || 'Objetivo General del Proyecto',
                actividadesMap: new Map(),
            });
        }

        const objGrupo = objetivosMap.get(objKey);
        const actId = item.id_actividades || `SIN_ID_${item.nombre}`;

        if (!objGrupo.actividadesMap.has(actId)) {
            objGrupo.actividadesMap.set(actId, {
                id_actividades: actId,
                nombre: item.actividad_nombre || item.nombre,
                registroActividad: null,
                subactividades: [],
            });
        }

        const actGrupo = objGrupo.actividadesMap.get(actId);
        if (!item.es_subactividad) {
            actGrupo.registroActividad = item;
            actGrupo.nombre = item.nombre;
        } else {
            actGrupo.subactividades.push(item);
        }
    });

    const resultado = [];
    let numObj = 0;

    objetivosMap.forEach((objGrupo) => {
        numObj++;
        const actividadesLista = [];
        let numAct = 0;

        const fechasDesdePlan = [];
        const fechasHastaPlan = [];
        let sumaHorasPlan = 0;
        let sumaPlanUtlvte = 0;
        let sumaPlanBenef = 0;
        let sumaPlanTotal = 0;
        let tienePresPlan = false;

        const fechasDesdeReal = [];
        const fechasHastaReal = [];
        let sumaHorasReal = 0;
        let sumaRealUtlvte = 0;
        let sumaRealBenef = 0;
        let sumaRealTotal = 0;

        objGrupo.actividadesMap.forEach((actGrupo) => {
            numAct++;
            const reg = actGrupo.registroActividad;
            const subs = actGrupo.subactividades;

            // Si la actividad no tiene fila directa, tomar datos base de sus subactividades
            const base = reg || subs[0] || {};
            const desdePlan = reg ? reg.fecha_desde_plan : (base.actividad_fecha_desde_plan || minFecha(subs.map((s) => s.fecha_desde_plan)));
            const hastaPlan = reg ? reg.fecha_hasta_plan : (base.actividad_fecha_hasta_plan || maxFecha(subs.map((s) => s.fecha_hasta_plan)));
            const horasPlan = reg ? Number(reg.horas_plan || 0) : Number(base.actividad_horas_plan || subs.reduce((a, s) => a + Number(s.horas_plan || 0), 0));

            const planUtlvte = reg ? reg.pres_plan_utlvte : base.actividad_pres_plan_utlvte;
            const planBenef = reg ? reg.pres_plan_benef : base.actividad_pres_plan_benef;
            const planTotal = reg ? reg.pres_plan_total : base.actividad_pres_plan_total;

            const desdeReal = reg?.fecha_inicio_real || minFecha(subs.map((s) => s.fecha_inicio_real));
            const hastaReal = reg?.fecha_fin_real || maxFecha(subs.map((s) => s.fecha_fin_real));

            const horasRealSub = subs.reduce((a, s) => a + Number(s.horas_ejecutadas || 0), 0);
            const realUtlvteSub = subs.reduce((a, s) => a + Number(s.pres_real_utlvte || 0), 0);
            const realBenefSub = subs.reduce((a, s) => a + Number(s.pres_real_benef || 0), 0);
            const realTotalSub = subs.reduce((a, s) => a + Number(s.pres_real_total || 0), 0);

            const horasReal = reg && Number(reg.horas_ejecutadas || 0) > 0 ? Number(reg.horas_ejecutadas) : (reg ? Number(reg.horas_ejecutadas || 0) : horasRealSub);
            const realUtlvte = reg && Number(reg.pres_real_utlvte || 0) > 0 ? Number(reg.pres_real_utlvte) : (reg ? Number(reg.pres_real_utlvte || 0) : realUtlvteSub);
            const realBenef = reg && Number(reg.pres_real_benef || 0) > 0 ? Number(reg.pres_real_benef) : (reg ? Number(reg.pres_real_benef || 0) : realBenefSub);
            const realTotal = reg && Number(reg.pres_real_total || 0) > 0 ? Number(reg.pres_real_total) : (reg ? Number(reg.pres_real_total || 0) : realTotalSub);

            // Acumular al Objetivo
            if (desdePlan) fechasDesdePlan.push(desdePlan);
            if (hastaPlan) fechasHastaPlan.push(hastaPlan);
            sumaHorasPlan += horasPlan;
            if (planUtlvte !== null && planUtlvte !== undefined) {
                sumaPlanUtlvte += Number(planUtlvte);
                tienePresPlan = true;
            }
            if (planBenef !== null && planBenef !== undefined) {
                sumaPlanBenef += Number(planBenef);
                tienePresPlan = true;
            }
            if (planTotal !== null && planTotal !== undefined) {
                sumaPlanTotal += Number(planTotal);
                tienePresPlan = true;
            }

            if (desdeReal) fechasDesdeReal.push(desdeReal);
            if (hastaReal) fechasHastaReal.push(hastaReal);
            sumaHorasReal += horasReal;
            sumaRealUtlvte += realUtlvte;
            sumaRealBenef += realBenef;
            sumaRealTotal += realTotal;

            actividadesLista.push({
                numero: `${numObj}.${numAct}`,
                nombre: actGrupo.nombre,
                fecha_desde_plan: desdePlan,
                fecha_hasta_plan: hastaPlan,
                horas_plan: horasPlan,
                pres_plan_utlvte: planUtlvte,
                pres_plan_benef: planBenef,
                pres_plan_total: planTotal,
                fecha_inicio_real: desdeReal,
                fecha_fin_real: hastaReal,
                horas_ejecutadas: horasReal,
                pres_real_utlvte: realUtlvte,
                pres_real_benef: realBenef,
                pres_real_total: realTotal,
                estado_cumplimiento: reg?.estado_cumplimiento || (subs[0]?.estado_cumplimiento ?? ''),
                subactividades: subs.map((s, idxSub) => ({
                    ...s,
                    numero: `${numObj}.${numAct}.${idxSub + 1}`,
                })),
            });
        });

        resultado.push({
            numero: numObj,
            detalle: objGrupo.detalle,
            fecha_desde_plan: minFecha(fechasDesdePlan),
            fecha_hasta_plan: maxFecha(fechasHastaPlan),
            horas_plan: sumaHorasPlan,
            pres_plan_utlvte: tienePresPlan ? sumaPlanUtlvte : null,
            pres_plan_benef: tienePresPlan ? sumaPlanBenef : null,
            pres_plan_total: tienePresPlan ? sumaPlanTotal : null,
            fecha_inicio_real: minFecha(fechasDesdeReal),
            fecha_fin_real: maxFecha(fechasHastaReal),
            horas_ejecutadas: sumaHorasReal,
            pres_real_utlvte: sumaRealUtlvte,
            pres_real_benef: sumaRealBenef,
            pres_real_total: sumaRealTotal,
            actividades: actividadesLista,
        });
    });

    return resultado;
}

/**
 * Estampa la fecha en la esquina inferior derecha DENTRO de la imagen usando Canvas.
 */
async function estamparFechaEnImagen(base64Src, textoFecha) {
    if (!base64Src || !textoFecha) return base64Src;

    return new Promise((resolve) => {
        const img = new Image();
        img.onload = () => {
            try {
                const maxW = 1100;
                const scale = img.width > maxW ? maxW / img.width : 1;
                const w = Math.round(img.width * scale);
                const h = Math.round(img.height * scale);

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');

                ctx.drawImage(img, 0, 0, w, h);

                const fontSize = Math.max(16, Math.round(w * 0.026));
                ctx.font = `bold ${fontSize}px monospace`;
                const textMetrics = ctx.measureText(textoFecha);
                const padX = Math.round(fontSize * 0.55);
                const padY = Math.round(fontSize * 0.35);
                const margin = Math.round(w * 0.02);

                const boxW = textMetrics.width + padX * 2;
                const boxH = fontSize + padY * 2;
                const x = w - boxW - margin;
                const y = h - boxH - margin;

                ctx.fillStyle = 'rgba(0, 0, 0, 0.58)';
                ctx.fillRect(x, y, boxW, boxH);

                ctx.fillStyle = '#FFFFFF';
                ctx.textBaseline = 'middle';
                ctx.fillText(textoFecha, x + padX, y + boxH / 2);

                resolve(canvas.toDataURL('image/jpeg', 0.88));
            } catch {
                resolve(base64Src);
            }
        };
        img.onerror = () => resolve(base64Src);
        img.src = base64Src;
    });
}

/**
 * Controlador de páginas y fondos institucionales para jsPDF.
 */
function crearContextoPdf(membretes) {
    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        compress: true,
    });

    const dibujarFondoPaginaActual = () => {
        const w = doc.internal.pageSize.getWidth();
        const h = doc.internal.pageSize.getHeight();
        const esHorizontal = w > h;
        const imgBg = esHorizontal ? membretes?.horizontal : membretes?.vertical;
        if (imgBg) {
            const fmt = imgBg.startsWith('data:image/jpeg') ? 'JPEG' : 'PNG';
            doc.addImage(imgBg, fmt, 0, 0, w, h, undefined, 'FAST');
        }
    };

    // Dibujar fondo en la primera hoja
    dibujarFondoPaginaActual();

    // Dibujar fondo automáticamente cada vez que jsPDF o autoTable añadan una nueva página
    doc.internal.events.subscribe('addPage', () => {
        dibujarFondoPaginaActual();
    });

    const nuevaPagina = (orientacion = 'portrait') => {
        doc.addPage('a4', orientacion);
        return MARGENES[orientacion].top;
    };

    const getInfoPagina = () => {
        const w = doc.internal.pageSize.getWidth();
        const h = doc.internal.pageSize.getHeight();
        const orientacion = w > h ? 'landscape' : 'portrait';
        return {
            w,
            h,
            orientacion,
            m: MARGENES[orientacion],
            anchoUtil: w - MARGENES[orientacion].left - MARGENES[orientacion].right,
        };
    };

    const asegurarEspacio = (yActual, alturaNecesaria) => {
        const { h, m, orientacion } = getInfoPagina();
        if (yActual + alturaNecesaria > h - m.bottom) {
            return nuevaPagina(orientacion);
        }
        return yActual;
    };

    const escribirTituloSeccion = (titulo, yActual) => {
        const { m, anchoUtil } = getInfoPagina();
        let y = asegurarEspacio(yActual, 10);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(9.5);
        doc.setTextColor(17, 24, 39);
        const lineas = doc.splitTextToSize(titulo.toUpperCase(), anchoUtil);
        doc.text(lineas, m.left, y);
        return y + lineas.length * 4.5 + 2;
    };

    const escribirBloqueNarrativo = (titulo, contenido, yActual) => {
        const { m, anchoUtil } = getInfoPagina();
        let y = escribirTituloSeccion(titulo, yActual);

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.setTextColor(31, 41, 55);

        const texto = textoSeguro(contenido, 'Sin información registrada.');
        const lineas = doc.splitTextToSize(texto, anchoUtil);

        for (let i = 0; i < lineas.length; i++) {
            y = asegurarEspacio(y, 5);
            doc.text(lineas[i], m.left, y);
            y += 4.3;
        }
        return y + 5;
    };

    const tablaBase = (config) => {
        const { m } = getInfoPagina();
        autoTable(doc, {
            margin: { top: m.top, right: m.right, bottom: m.bottom, left: m.left },
            theme: 'grid',
            styles: {
                font: 'helvetica',
                fontSize: 7.5,
                cellPadding: 1.5,
                lineColor: [17, 24, 39],
                lineWidth: 0.2,
                textColor: [17, 24, 39],
                valign: 'middle',
                overflow: 'linebreak',
            },
            headStyles: {
                fillColor: [243, 244, 246],
                textColor: [17, 24, 39],
                fontStyle: 'bold',
                halign: 'center',
                fontSize: 7,
            },
            ...config,
        });
        return doc.lastAutoTable.finalY + 4;
    };

    return {
        doc,
        nuevaPagina,
        getInfoPagina,
        asegurarEspacio,
        escribirTituloSeccion,
        escribirBloqueNarrativo,
        tablaBase,
    };
}

/**
 * Dibuja el bloque de firmas ("Elaborado por" y "Revisado por") en una tabla
 * independiente SIN cabecera, asegurando que no se parta entre páginas.
 */
function renderBloqueFirmas(ctx, op, textoCargoRevisado = 'Responsable de Vinculación con la Sociedad de Facultad') {
    const doc = ctx.doc;
    const altoNecesario = 46; // mm aproximados que ocupa el bloque completo de firmas
    const limiteInferior = doc.internal.pageSize.getHeight() - (ctx.margenInferior || 18);

    let startY = doc.lastAutoTable ? doc.lastAutoTable.finalY : ctx.margenSuperior || 25;

    // Si no cabe completo en la hoja actual, pasar limpio a una nueva hoja sin repetir encabezados de la tabla anterior
    if (startY + altoNecesario > limiteInferior) {
        startY = ctx.nuevaPagina('landscape');
    }

    const responsableNombre = (op.responsable_vinculacion_nombre || '').trim();

    return ctx.tablaBase({
        startY,
        head: [],
        showHead: 'never',
        rowPageBreak: 'avoid',
        body: [
            [{ content: 'Elaborado por:', colSpan: 3, styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } }],
            [
                {
                    content: `\n\n..........................................................\n${op.director_nombre || ''}\nDirector(a) de proyecto de vinculación con la sociedad de la carrera`,
                    styles: { halign: 'center' },
                },
                {
                    content: `\n\n..........................................................\n${op.subdirector_nombre || ' '}\nSubdirector(a) de proyecto de vinculación con la sociedad de la carrera`,
                    styles: { halign: 'center' },
                },
                {
                    content: `\n\n..........................................................\n${op.docente_tutor_nombre || ''}\nDocente Tutor de la materia de Vinculación`,
                    styles: { halign: 'center' },
                },
            ],
            [{ content: 'Revisado por:', colSpan: 3, styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } }],
            [
                {
                    content: `\n\n..........................................................\n${responsableNombre ? responsableNombre + '\n' : ''}${textoCargoRevisado}`,
                    colSpan: 3,
                    styles: { halign: 'center' },
                },
            ],
        ],
        columnStyles: {
            0: { cellWidth: 91 },
            1: { cellWidth: 91 },
            2: { cellWidth: 91 },
        },
    });
}

/* ============================================================================
   BLOQUES REUTILIZABLES (PORTADA, ACTIVIDADES, MONITOREO, FIRMAS, ANEXOS)
   ============================================================================ */

function renderPortada(ctx, data, subtituloTipo) {
    const { doc, getInfoPagina } = ctx;
    const { w, m, anchoUtil } = getInfoPagina();
    const centroX = w / 2;
    let y = m.top + 22;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(13);
    doc.setTextColor(17, 24, 39);
    doc.text('EJECUCIÓN Y SEGUIMIENTO DE PROYECTOS DE VINCULACIÓN', centroX, y, { align: 'center' });
    y += 18;

    doc.setFontSize(11);
    doc.text(subtituloTipo.toUpperCase(), centroX, y, { align: 'center' });
    y += 8;

    if (data.datos_operativos.mes_nombre && subtituloTipo.includes('MENSUAL')) {
        doc.text(data.datos_operativos.mes_nombre, centroX, y, { align: 'center' });
        y += 16;
    } else {
        y += 10;
    }

    doc.text('PERIODO:', centroX, y, { align: 'center' });
    y += 7;
    doc.text(textoSeguro(data.habilitacion.periodo_lectivo, 'N/A'), centroX, y, { align: 'center' });
    y += 18;

    doc.text('NOMBRE DEL PROYECTO:', centroX, y, { align: 'center' });
    y += 8;
    const tituloProy = textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre);
    const lineasProy = doc.splitTextToSize(tituloProy, anchoUtil - 20);
    doc.text(lineasProy, centroX, y, { align: 'center' });
    y += lineasProy.length * 6 + 14;

    doc.text('DIRECTOR(A) DEL PROYECTO DE VINCULACIÓN:', centroX, y, { align: 'center' });
    y += 8;
    doc.setFont('helvetica', 'normal');
    doc.text(textoSeguro(data.datos_operativos.director_nombre), centroX, y, { align: 'center' });
}

function renderMatrizActividades(ctx, data, titulo = '1. LAS ACTIVIDADES POR COMPONENTE/OBJETIVO') {
    let y = ctx.nuevaPagina('landscape');
    y = ctx.escribirTituloSeccion(titulo, y);

    const objetivosAgrupados = agruparSeguimientoPorObjetivo(data.datos_operativos.actividades_seguimiento || []);
    const filas = [];

    objetivosAgrupados.forEach((obj) => {
        // 1. Fila del Objetivo
        filas.push([
            {
                content: `Objetivo ${obj.numero}: ${obj.detalle}`,
                styles: { fontStyle: 'bold', fillColor: [249, 250, 251] },
            },
            { content: fmtFecha(obj.fecha_desde_plan), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtFecha(obj.fecha_hasta_plan), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: obj.horas_plan || '', styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_plan_utlvte), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_plan_benef), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_plan_total), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtFecha(obj.fecha_inicio_real), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtFecha(obj.fecha_fin_real), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: obj.horas_ejecutadas ?? '', styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_real_utlvte), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_real_benef), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtMoneda(obj.pres_real_total), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
        ]);

        // 2. Actividades del Objetivo
        obj.actividades.forEach((act) => {
            filas.push([
                { content: `Actividad ${act.numero}: ${act.nombre}`, styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_desde_plan), styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_hasta_plan), styles: { fontStyle: 'bold' } },
                { content: act.horas_plan || '', styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_plan_utlvte), styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_plan_benef), styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_plan_total), styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_inicio_real), styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_fin_real), styles: { fontStyle: 'bold' } },
                { content: act.horas_ejecutadas ?? '', styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_real_utlvte), styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_real_benef), styles: { fontStyle: 'bold' } },
                { content: fmtMoneda(act.pres_real_total), styles: { fontStyle: 'bold' } },
            ]);

            // 3. Subactividades
            act.subactividades.forEach((sub) => {
                filas.push([
                    {
                        content: `Subactividad ${sub.numero}: ${sub.nombre}`,
                        styles: { cellPadding: { top: 1.5, right: 1.5, bottom: 1.5, left: 4 } },
                    },
                    fmtFecha(sub.fecha_desde_plan),
                    fmtFecha(sub.fecha_hasta_plan),
                    sub.horas_plan || '',
                    fmtMoneda(sub.pres_plan_utlvte),
                    fmtMoneda(sub.pres_plan_benef),
                    fmtMoneda(sub.pres_plan_total),
                    fmtFecha(sub.fecha_inicio_real),
                    fmtFecha(sub.fecha_fin_real),
                    sub.horas_ejecutadas ?? '',
                    fmtMoneda(sub.pres_real_utlvte),
                    fmtMoneda(sub.pres_real_benef),
                    fmtMoneda(sub.pres_real_total),
                ]);
            });
        });
    });

    if (filas.length === 0) {
        filas.push([{ content: 'Sin actividades registradas en este informe.', colSpan: 13, styles: { halign: 'center' } }]);
    }

    ctx.tablaBase({
        startY: y,
        rowPageBreak: 'avoid', // Evita que una fila se parta a la mitad en el salto de página
        head: [
            [
                { content: 'COMPONENTES / ACTIVIDADES / SUB-ACTIVIDADES', rowSpan: 2 },
                { content: 'TIEMPO PLANIFICADO', colSpan: 3 },
                { content: 'PRESUPUESTO PLANIFICADO', colSpan: 3 },
                { content: 'TIEMPO DE EJECUCIÓN REAL', colSpan: 3 },
                { content: 'PRESUPUESTO DE EJECUCIÓN REAL', colSpan: 3 },
            ],
            [
                'DESDE', 'HASTA', '# HRS',
                'APORTE UTLVTE', 'APORTE ENT. BENEF.', 'TOTAL USD',
                'DESDE', 'HASTA', '# HRS',
                'APORTE UTLVTE', 'APORTE ENT. BENEF.', 'TOTAL USD',
            ],
        ],
        body: filas,
        columnStyles: {
            0: { cellWidth: 68 },
            1: { halign: 'center', cellWidth: 17 },
            2: { halign: 'center', cellWidth: 17 },
            3: { halign: 'center', cellWidth: 11 },
            4: { halign: 'right', cellWidth: 17 },
            5: { halign: 'right', cellWidth: 18 },
            6: { halign: 'right', cellWidth: 17 },
            7: { halign: 'center', cellWidth: 17 },
            8: { halign: 'center', cellWidth: 17 },
            9: { halign: 'center', cellWidth: 11 },
            10: { halign: 'right', cellWidth: 17 },
            11: { halign: 'right', cellWidth: 18 },
            12: { halign: 'right', cellWidth: 18 },
        },
    });

    // Firmas fuera de la tabla principal para que no arrastren el encabezado
    return renderBloqueFirmas(
        ctx,
        data.datos_operativos,
        'Responsable de Vinculación con la Sociedad de Facultad'
    );
}

function renderMatrizMonitoreo(ctx, data) {
    let y = ctx.nuevaPagina('landscape');
    const op = data.datos_operativos;
    const parcial = textoSeguro(data.informe?.parcial, `${op.mes_nombre} ${data.habilitacion.anio || ''}`);

    y = ctx.escribirTituloSeccion(`2. MATRIZ DE MONITOREO POR OBJETIVOS Y ACTIVIDADES (${parcial.toUpperCase()})`, y);

    const docentesTxt = (op.actividades_docentes || [])
        .map((d, i) => `${i + 1}. ${d.nombre}`)
        .join('\n') || 'Sin docentes registrados';

    const estudiantes = op.asistencia_estudiantes || [];
    const mitad = Math.ceil(Math.max(4, estudiantes.length) / 2);
    const estIzq = estudiantes.slice(0, mitad).map((e, i) => `${i + 1}. ${e.nombre}`).join('\n');
    const estDer = estudiantes.slice(mitad).map((e, i) => `${mitad + i + 1}. ${e.nombre}`).join('\n');

    y = ctx.tablaBase({
        startY: y,
        rowPageBreak: 'avoid',
        body: [
            [
                { content: 'PARCIAL / MES REPORTADO:', colSpan: 2, styles: { fontStyle: 'bold' } },
                { content: parcial, colSpan: 2 },
                { content: 'PERÍODO ACADÉMICO:', colSpan: 2, styles: { fontStyle: 'bold' } },
                { content: textoSeguro(data.habilitacion.periodo_lectivo, 'N/A'), colSpan: 2 },
            ],
            [
                { content: 'NOMBRE DEL PROGRAMA:', colSpan: 2, styles: { fontStyle: 'bold' } },
                { content: op.programa_nombre, colSpan: 2 },
                { content: 'NOMBRE DEL PROYECTO:', colSpan: 2, styles: { fontStyle: 'bold' } },
                {
                    content: `${textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre)} | CÓDIGO: ${textoSeguro(data.proyecto?.proyect_cod)}`,
                    colSpan: 2,
                },
            ],
            [
                { content: 'DOCENTE TUTOR(A):', colSpan: 2, styles: { fontStyle: 'bold', halign: 'center', fillColor: [243, 244, 246] } },
                { content: 'DOCENTES PARTICIPANTES', colSpan: 2, styles: { fontStyle: 'bold', halign: 'center', fillColor: [243, 244, 246] } },
                { content: 'ESTUDIANTES PARTICIPANTES', colSpan: 4, styles: { fontStyle: 'bold', halign: 'center', fillColor: [243, 244, 246] } },
            ],
            [
                { content: op.docente_tutor_nombre, colSpan: 2, styles: { halign: 'center' } },
                { content: docentesTxt, colSpan: 2, styles: { valign: 'top' } },
                { content: estIzq || ' ', colSpan: 2, styles: { valign: 'top' } },
                { content: estDer || ' ', colSpan: 2, styles: { valign: 'top' } },
            ],
        ],
    });

    const objetivosAgrupados = agruparSeguimientoPorObjetivo(op.actividades_seguimiento || []);
    const filasAvance = [];

    objetivosAgrupados.forEach((obj) => {
        filasAvance.push([
            { content: `Objetivo ${obj.numero}: ${obj.detalle}`, styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtFecha(obj.fecha_inicio_real), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: fmtFecha(obj.fecha_fin_real), styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: obj.horas_ejecutadas ?? '', styles: { fontStyle: 'bold', fillColor: [249, 250, 251] } },
            { content: '', styles: { fillColor: [249, 250, 251] } },
            { content: '', styles: { fillColor: [249, 250, 251] } },
            { content: '', styles: { fillColor: [249, 250, 251] } },
            { content: '', styles: { fillColor: [249, 250, 251] } },
        ]);

        obj.actividades.forEach((act) => {
            filasAvance.push([
                { content: `Actividad ${act.numero}: ${act.nombre}`, styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_inicio_real), styles: { fontStyle: 'bold' } },
                { content: fmtFecha(act.fecha_fin_real), styles: { fontStyle: 'bold' } },
                { content: act.horas_ejecutadas ?? '', styles: { fontStyle: 'bold' } },
                act.estado_cumplimiento === 'EN_PROCESO' ? 'X' : '',
                act.estado_cumplimiento === 'CONCLUIDA' ? 'X' : '',
                act.estado_cumplimiento === 'NO_CONCLUIDA' ? 'X' : '',
                act.estado_cumplimiento === 'REPROGRAMADA' ? 'X' : '',
            ]);

            act.subactividades.forEach((sub) => {
                filasAvance.push([
                    {
                        content: `Subactividad ${sub.numero}: ${sub.nombre}`,
                        styles: { cellPadding: { top: 1.5, right: 1.5, bottom: 1.5, left: 4 } },
                    },
                    fmtFecha(sub.fecha_inicio_real),
                    fmtFecha(sub.fecha_fin_real),
                    sub.horas_ejecutadas ?? '',
                    sub.estado_cumplimiento === 'EN_PROCESO' ? 'X' : '',
                    sub.estado_cumplimiento === 'CONCLUIDA' ? 'X' : '',
                    sub.estado_cumplimiento === 'NO_CONCLUIDA' ? 'X' : '',
                    sub.estado_cumplimiento === 'REPROGRAMADA' ? 'X' : '',
                ]);
            });
        });
    });

    if (filasAvance.length === 0) {
        filasAvance.push([{ content: 'Sin registros de avance.', colSpan: 8, styles: { halign: 'center' } }]);
    }

    const avancePct = data.informe?.porcentaje_avance_global ?? data.habilitacion.porcentaje_llenado ?? 0;
    const obsTxt = textoSeguro(data.variables?.observaciones_generales || data.habilitacion.observaciones_revision);

    filasAvance.push([{ content: `OBSERVACIONES: ${obsTxt}`, colSpan: 8, styles: { fontStyle: 'bold' } }]);
    filasAvance.push([{ content: `AVANCE DEL PROYECTO EN PORCENTAJE: ${avancePct}%`, colSpan: 8, styles: { fontStyle: 'bold' } }]);

    ctx.tablaBase({
        startY: y - 2,
        rowPageBreak: 'avoid', // Evita filas cortadas a la mitad en el salto de página
        head: [
            [{ content: 'CUADRO DE AVANCE', colSpan: 8 }],
            [
                { content: 'OBJETIVOS / ACTIVIDADES', rowSpan: 2 },
                { content: 'TIEMPO', colSpan: 3 },
                { content: 'CUMPLIMIENTO', colSpan: 4 },
            ],
            ['DESDE', 'HASTA', 'N° HORAS', 'EN PROCESO', 'CONCLUIDA', 'NO CONCLUIDA', 'REPROGRAMADA'],
        ],
        body: filasAvance,
        columnStyles: {
            0: { cellWidth: 105 },
            1: { halign: 'center', cellWidth: 22 },
            2: { halign: 'center', cellWidth: 22 },
            3: { halign: 'center', cellWidth: 20 },
            4: { halign: 'center', fontStyle: 'bold', cellWidth: 24 },
            5: { halign: 'center', fontStyle: 'bold', cellWidth: 24 },
            6: { halign: 'center', fontStyle: 'bold', cellWidth: 26 },
            7: { halign: 'center', fontStyle: 'bold', cellWidth: 30 },
        },
    });

    // Firmas en tabla independiente sin head para evitar que se repita CUADRO DE AVANCE
    return renderBloqueFirmas(
        ctx,
        op,
        'Responsable de Vinculación con la Sociedad de Facultad'
    );
}

function renderAsistenciaEstudiantes(ctx, data) {
    let y = ctx.nuevaPagina('landscape');
    const { doc, getInfoPagina } = ctx;
    const { w, m, anchoUtil } = getInfoPagina();
    const op = data.datos_operativos;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.text('UNIVERSIDAD TÉCNICA LUIS VARGAS TORRES DE ESMERALDAS', w / 2, y, { align: 'center' });
    y += 4.5;
    doc.text('VICERRECTORADO DE INVESTIGACIÓN, INNOVACIÓN Y POSGRADOS', w / 2, y, { align: 'center' });
    y += 4.5;
    doc.text('PROYECTO DE VINCULACIÓN CON LA SOCIEDAD', w / 2, y, { align: 'center' });
    y += 7;

    doc.setFontSize(8.5);
    const meta = [
        'REGISTRO DE ASISTENCIA DE ESTUDIANTES PARTICIPANTES',
        `FACULTAD: ${op.facultad_nombre}`,
        `CARRERA: ${op.carrera_nombre}`,
        `PROYECTO ACADÉMICO DE PRÁCTICAS PRE-PROFESIONALES DE SERVICIO A LA COMUNIDAD DE VINCULACIÓN CON LA SOCIEDAD: ${textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre)}`,
        `PERÍODO ACADÉMICO: ${textoSeguro(data.habilitacion.periodo_lectivo, 'N/A')}`,
    ];
    meta.forEach((linea) => {
        const div = doc.splitTextToSize(linea, anchoUtil);
        doc.text(div, m.left, y);
        y += div.length * 4;
    });
    y += 2;

    const filas = (op.asistencia_estudiantes || []).map((est) => [
        { content: est.nombre, styles: { minCellHeight: 7 } },
        { content: est.cedula, styles: { halign: 'center' } },
        '',
    ]);

    if (filas.length === 0) {
        filas.push([{ content: 'Sin estudiantes registrados en este informe.', colSpan: 3, styles: { halign: 'center' } }]);
    }

    y = ctx.tablaBase({
        startY: y,
        head: [['APELLIDO Y NOMBRE', 'C.C', 'FIRMA']],
        body: filas,
        columnStyles: {
            0: { cellWidth: 130 },
            1: { cellWidth: 65, halign: 'center' },
            2: { cellWidth: 78 },
        },
    });

    return ctx.tablaBase({
        startY: y + 4,
        body: [[
            {
                content: `\n\n..........................................................\n${op.director_nombre}\nDirector(a) de proyecto de vinculación con la sociedad de la carrera`,
                styles: { halign: 'center' },
            },
            {
                content: `\n\n..........................................................\nCoordinador(a) entidad beneficiaria`,
                styles: { halign: 'center' },
            },
        ]],
    });
}

function renderRegistroBeneficiarios(ctx, data) {
    let y = ctx.nuevaPagina('landscape');
    const { doc, getInfoPagina } = ctx;
    const { w, m, anchoUtil } = getInfoPagina();
    const op = data.datos_operativos;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.text('UNIVERSIDAD TÉCNICA LUIS VARGAS TORRES DE ESMERALDAS', w / 2, y, { align: 'center' });
    y += 4.5;
    doc.text('VICERRECTORADO DE INVESTIGACIÓN, INNOVACIÓN Y POSGRADOS', w / 2, y, { align: 'center' });
    y += 4.5;
    doc.text('PROYECTO DE VINCULACIÓN CON LA SOCIEDAD', w / 2, y, { align: 'center' });
    y += 7;

    doc.setFontSize(8.5);
    const meta = [
        'REGISTRO DE BENEFICIARIOS(AS)',
        `FACULTAD EJECUTORA: ${op.facultad_nombre}`,
        `CARRERA EJECUTORA: ${op.carrera_nombre}`,
        `PROYECTO ACADÉMICO DE PRÁCTICAS PRE-PROFESIONALES DE SERVICIO A LA COMUNIDAD DE VINCULACIÓN CON LA SOCIEDAD: ${textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre)}`,
    ];
    meta.forEach((linea) => {
        const div = doc.splitTextToSize(linea, anchoUtil);
        doc.text(div, m.left, y);
        y += div.length * 4;
    });
    y += 2;

    const filas = (op.beneficiarios || []).map((b, i) => [
        i + 1,
        b.cedula ? `${b.nombres_apellidos}\nCI: ${b.cedula}` : b.nombres_apellidos,
        b.sexo,
        b.edad || '-',
        b.tiene_discapacidad ? `SÍ${b.tipo_grado_discapacidad ? ` (${b.tipo_grado_discapacidad})` : ''}` : 'NO',
        b.pueblo_nacionalidad,
        b.movilidad_humana ? 'SÍ' : 'NO',
        b.provincia,
        b.canton,
        b.parroquia,
    ]);

    if (filas.length === 0) {
        filas.push([{ content: 'Sin beneficiarios registrados en este informe.', colSpan: 10, styles: { halign: 'center' } }]);
    }

    y = ctx.tablaBase({
        startY: y,
        head: [[
            'No.',
            'APELLIDOS Y NOMBRES\nBENEFICIARIO/A(S)',
            'SEXO',
            'EDAD',
            'DISCAPACIDAD',
            'PUEBLO Y\nNACIONALIDAD',
            'MOVILIDAD',
            'PROVINCIA',
            'CANTÓN',
            'PARROQUIA',
        ]],
        body: filas,
        columnStyles: {
            0: { halign: 'center', cellWidth: 10 },
            1: { cellWidth: 58 },
            2: { halign: 'center', cellWidth: 22 },
            3: { halign: 'center', cellWidth: 13 },
            4: { halign: 'center', cellWidth: 26 },
            5: { halign: 'center', cellWidth: 34 },
            6: { halign: 'center', cellWidth: 20 },
            7: { halign: 'center', cellWidth: 28 },
            8: { halign: 'center', cellWidth: 28 },
            9: { halign: 'center', cellWidth: 34 },
        },
    });

    return ctx.tablaBase({
        startY: y + 4,
        body: [[
            {
                content: `\n\n..........................................................\n${op.director_nombre}\nDirector(a) de proyecto de vinculación con la sociedad de la carrera`,
                styles: { halign: 'center' },
            },
            {
                content: `\n\n..........................................................\nCoordinador(a) entidad beneficiaria`,
                styles: { halign: 'center' },
            },
        ]],
    });
}

async function renderAnexosFotograficos(ctx, data, titulo = 'ANEXOS') {
    const evidencias = data.datos_operativos.evidencias || [];
    if (evidencias.length === 0) return;

    let y = ctx.nuevaPagina('portrait');
    const { doc, getInfoPagina } = ctx;
    const { w, anchoUtil } = getInfoPagina();

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.text(titulo, w / 2, y, { align: 'center' });
    y += 8;

    for (const ev of evidencias) {
        if (ev.base64_src) {
            const imgEstampada = await estamparFechaEnImagen(ev.base64_src, ev.fecha_formateada);
            const props = doc.getImageProperties(imgEstampada);
            const maxW = 135;
            const maxH = 95;
            const ratio = Math.min(maxW / props.width, maxH / props.height);
            const imgW = props.width * ratio;
            const imgH = props.height * ratio;

            const pie = [
                ev.descripcion_pie_foto,
                ev.coordenadas_lat_lng ? `(${ev.coordenadas_lat_lng})` : '',
            ].filter(Boolean).join(' ');
            const lineasPie = pie ? doc.splitTextToSize(pie, anchoUtil - 10) : [];
            const bloqueH = imgH + lineasPie.length * 4 + 8;

            y = ctx.asegurarEspacio(y, bloqueH);

            const x = (w - imgW) / 2;
            doc.addImage(imgEstampada, 'JPEG', x, y, imgW, imgH, undefined, 'MEDIUM');
            y += imgH + 4;

            if (lineasPie.length > 0) {
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(8.5);
                doc.text(lineasPie, w / 2, y, { align: 'center' });
                y += lineasPie.length * 4 + 6;
            } else {
                y += 6;
            }
        } else {
            y = ctx.asegurarEspacio(y, 12);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(8.5);
            doc.text(
                `[${ev.tipo_archivo}] ${ev.nombre_archivo} ${ev.fecha_formateada ? `- ${ev.fecha_formateada}` : ''}`,
                w / 2,
                y,
                { align: 'center' }
            );
            y += 8;
        }
    }
}

/**
 * Renderiza cualquier campo manual adicional configurado en la plantilla que tenga contenido
 * y no haya sido impreso aún.
 */
function renderCamposManualesRestantes(ctx, data, clavesUsadas, yActual) {
    let y = yActual;
    const usados = new Set(clavesUsadas);

    (data.campos || []).forEach((campo) => {
        if (campo.origen === 'MANUAL' && !usados.has(campo.clave) && textoSeguro(campo.valor) !== '') {
            y = ctx.escribirBloqueNarrativo(campo.etiqueta, campo.valor, y);
        }
    });

    return y;
}

/* ============================================================================
   CONSTRUCTORES ESPECÍFICOS POR FORMATO DEL CATÁLOGO
   ============================================================================ */

async function construirAnexo07(ctx, data) {
    renderPortada(ctx, data, 'INFORME MENSUAL');
    renderMatrizActividades(ctx, data, '1. LAS ACTIVIDADES POR COMPONENTE/OBJETIVO');
    renderMatrizMonitoreo(ctx, data);

    let y = ctx.nuevaPagina('portrait');
    y = ctx.escribirBloqueNarrativo('5. RESULTADOS OBTENIDOS', data.variables?.resultados_obtenidos, y);
    y = ctx.escribirBloqueNarrativo('6. CONCLUSIONES', data.variables?.conclusiones_mensuales, y);
    y = ctx.escribirBloqueNarrativo(
        '7. OBSERVACIONES GENERALES RESPECTO A LA EJECUCIÓN DE LAS ACTIVIDADES, RESULTADOS Y/O PRESUPUESTO DEL PROYECTO',
        data.variables?.observaciones_generales,
        y
    );
    renderCamposManualesRestantes(ctx, data, ['resultados_obtenidos', 'conclusiones_mensuales', 'observaciones_generales'], y);

    renderAsistenciaEstudiantes(ctx, data);
    renderRegistroBeneficiarios(ctx, data);
    await renderAnexosFotograficos(ctx, data, 'ANEXOS');
}

async function construirAnexo08(ctx, data) {
    renderPortada(ctx, data, 'INFORME SEMESTRAL');
    renderMatrizActividades(ctx, data, '1. DESCRIPCIÓN DE LAS ACTIVIDADES POR COMPONENTE/OBJETIVOS');
    renderMatrizMonitoreo(ctx, data);

    // Resumen semanal por docente (1 a 17 semanas)
    const op = data.datos_operativos;
    const detalleDoc = op.detalle_actividades_docentes || [];
    if (detalleDoc.length > 0) {
        let y = ctx.nuevaPagina('portrait');
        y = ctx.escribirTituloSeccion(
            'RESUMEN DE ACTIVIDADES CUMPLIDAS POR CADA DOCENTE PARTICIPANTE EN LA PLANIFICACIÓN, EJECUCIÓN, MONITOREO Y EVALUACIÓN DEL PROYECTO',
            y
        );

        const porDocente = {};
        detalleDoc.forEach((item) => {
            if (!porDocente[item.cedula]) {
                porDocente[item.cedula] = { nombre: item.nombre, registros: [] };
            }
            porDocente[item.cedula].registros.push(item);
        });

        Object.values(porDocente).forEach((grupo) => {
            let totalHoras = 0;
            const filas = grupo.registros.map((r) => {
                totalHoras += Number(r.horas || 0);
                return [
                    r.numero_semana,
                    fmtFecha(r.fecha_inicio),
                    fmtFecha(r.fecha_fin),
                    r.horas,
                    r.actividades_cumplidas,
                    r.observaciones,
                ];
            });
            filas.push([
                { content: 'TOTAL HORAS', colSpan: 3, styles: { fontStyle: 'bold', halign: 'right' } },
                { content: totalHoras, styles: { fontStyle: 'bold', halign: 'center' } },
                { content: '', colSpan: 2 },
            ]);
            filas.push([
                {
                    content: `\n\nF: __________________________________________________\n${grupo.nombre}\nDOCENTE PARTICIPANTE DEL PROYECTO`,
                    colSpan: 6,
                    styles: { halign: 'center' },
                },
            ]);

            y = ctx.tablaBase({
                startY: y,
                head: [
                    [{ content: `NOMBRE DEL DOCENTE PARTICIPANTE – TUTOR DEL PROYECTO: ${grupo.nombre}`, colSpan: 6 }],
                    ['SEMANA', 'FECHA INICIO', 'FECHA FIN', '# HORAS', 'ACTIVIDADES CUMPLIDAS', 'OBSERVACIONES'],
                ],
                body: filas,
                columnStyles: {
                    0: { halign: 'center', cellWidth: 16 },
                    1: { halign: 'center', cellWidth: 22 },
                    2: { halign: 'center', cellWidth: 22 },
                    3: { halign: 'center', cellWidth: 16 },
                    4: { cellWidth: 64 },
                    5: { cellWidth: 42 },
                },
            });
        });
    }

    // Articulación, Impacto, Resultados y Evaluación
    let y = ctx.nuevaPagina('portrait');
    y = ctx.escribirBloqueNarrativo(
        'MATRIZ DE ANÁLISIS DE ARTICULACIÓN, DOCENCIA, INVESTIGACIÓN Y VINCULACIÓN',
        data.variables?.articulacion_docencia_inves,
        y
    );
    y = ctx.escribirBloqueNarrativo('IMPACTO DEL PROYECTO (BASADO EN ANEXO 10)', data.variables?.impacto_anexo10, y);
    y = ctx.escribirBloqueNarrativo('EVALUACIÓN NARRATIVA DE RESULTADOS POR OBJETIVO', data.variables?.evaluacion_resultados, y);

    // Indicadores de eficiencia calculados dinámicamente desde los datos del proyecto e informe
    const p = data.proyecto || {};
    const actSeg = op.actividades_seguimiento || [];
    const benAtendidos = (op.beneficiarios || []).reduce((acc, b) => acc + Number(b.cantidad || 1), 0);
    const benObjetivo = Number(p.proyect_total_num_direct || 0);
    const actEjecutadas = actSeg.filter((a) => !a.es_subactividad && a.estado_cumplimiento === 'CONCLUIDA').length;
    const actProgramadas = actSeg.filter((a) => !a.es_subactividad).length;

    const cob = benObjetivo > 0 ? Math.min(100, (benAtendidos / benObjetivo) * 100) : 0;
    const gca = actProgramadas > 0 ? (actEjecutadas / actProgramadas) * 100 : 0;
    const gco = Number(data.informe?.porcentaje_avance_global || gca);
    const efTotal = (cob + gca + gco) / 3;

    y = ctx.escribirTituloSeccion('EVALUACIÓN – INDICADORES DE GESTIÓN (EFICIENCIA)', y);
    y = ctx.tablaBase({
        startY: y,
        head: [['INDICADOR', 'FÓRMULA / CÁLCULO', 'META', 'RESULTADO']],
        body: [
            ['Porcentaje de Cobertura (a)', `(${benAtendidos} atendidos / ${benObjetivo || 0} objetivo) × 100`, '100%', `${cob.toFixed(2)}%`],
            ['Cumplimiento de Actividades (b)', `(${actEjecutadas} concluidas / ${actProgramadas} programadas) × 100`, '100%', `${gca.toFixed(2)}%`],
            ['Cumplimiento de Objetivos (c)', 'Avance global verificado por objetivos', '100%', `${gco.toFixed(2)}%`],
            [{ content: 'EFICIENCIA TOTAL (ET = (a+b+c)/3)', colSpan: 3, styles: { fontStyle: 'bold', halign: 'right' } }, { content: `${efTotal.toFixed(2)}%`, styles: { fontStyle: 'bold', halign: 'center' } }],
        ],
    });

    renderAsistenciaEstudiantes(ctx, data);
    renderRegistroBeneficiarios(ctx, data);

    y = ctx.nuevaPagina('portrait');
    y = ctx.escribirBloqueNarrativo(
        '7. CONCLUSIONES Y 8. OBSERVACIONES GENERALES',
        data.variables?.conclusiones_observaciones,
        y
    );
    y = renderCamposManualesRestantes(
        ctx,
        data,
        ['articulacion_docencia_inves', 'impacto_anexo10', 'evaluacion_resultados', 'conclusiones_observaciones'],
        y
    );

    ctx.tablaBase({
        startY: y + 4,
        body: [
            [{ content: 'Elaborado por:', colSpan: 3, styles: { fontStyle: 'bold' } }],
            [
                { content: `\n\n........................................\n${op.director_nombre}\nDirector(a) de proyecto`, styles: { halign: 'center' } },
                { content: `\n\n........................................\n${op.subdirector_nombre || ' '}\nSubdirector(a) de proyecto`, styles: { halign: 'center' } },
                { content: `\n\n........................................\n${op.docente_tutor_nombre}\nDocente participante`, styles: { halign: 'center' } },
            ],
            [{ content: 'Revisado por:', colSpan: 3, styles: { fontStyle: 'bold' } }],
            [{ content: '\n\n........................................\nCoordinador(a) de la Unidad de Vinculación con la Sociedad de Facultad', colSpan: 3, styles: { halign: 'center' } }],
        ],
    });

    await renderAnexosFotograficos(ctx, data, 'ANEXOS');
}

async function construirAnexo09(ctx, data) {
    const p = data.proyecto || {};
    const op = data.datos_operativos;
    let y = ctx.nuevaPagina('portrait');
    const { doc, getInfoPagina } = ctx;
    const { w } = getInfoPagina();

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(12);
    doc.text('UNIVERSIDAD TÉCNICA "LUIS VARGAS TORRES" DE ESMERALDAS', w / 2, y, { align: 'center' });
    y += 6;
    doc.setFontSize(11);
    doc.text('INFORME FINAL DE PROYECTO DE VINCULACIÓN', w / 2, y, { align: 'center' });
    y += 5;
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text('Vicerrectorado de Investigación, Vinculación y Posgrado - Dirección de Vinculación con la Sociedad', w / 2, y, { align: 'center' });
    y += 8;

    y = ctx.escribirTituloSeccion('1. DATOS GENERALES', y);
    y = ctx.tablaBase({
        startY: y,
        body: [
            [{ content: 'Título del Proyecto (Español):', styles: { fontStyle: 'bold', cellWidth: 55 } }, textoSeguro(p.proyect_titulo || p.proyect_nombre)],
            [{ content: 'Título del Proyecto (Inglés):', styles: { fontStyle: 'bold' } }, textoSeguro(p.proyect_titulo_en, 'N/A')],
            [{ content: 'Código / Convocatoria:', styles: { fontStyle: 'bold' } }, `${textoSeguro(p.proyect_cod)} | ${textoSeguro(p.invi_convocatoria?.nombre_convocatoria, '')}`],
            [{ content: 'Facultad / Carrera:', styles: { fontStyle: 'bold' } }, `${op.facultad_nombre} - ${op.carrera_nombre}`],
            [{ content: 'Tipo / Cobertura:', styles: { fontStyle: 'bold' } }, `${textoSeguro(p.proyect_tipo)} | ${textoSeguro(p.proyect_cobertura)}`],
            [{ content: 'Plazo Planificado / Real:', styles: { fontStyle: 'bold' } }, `Plan: ${fmtFecha(p.fechainicio)} al ${fmtFecha(p.fechafin)} | Real: ${fmtFecha(p.fechainicio_real)} al ${fmtFecha(p.fechafin_real)} (${textoSeguro(p.proyect_duracion_mes, '0')} meses)`],
        ],
    });

    y = ctx.escribirBloqueNarrativo('1.1 MATRIZ DE VERIFICACIÓN DE INDICADORES DE OBJETIVOS', data.variables?.matriz_indicadores_objetivos, y);
    y = ctx.escribirBloqueNarrativo('1.3 ANTECEDENTES', p.proyect_antecedentes, y);
    y = ctx.escribirBloqueNarrativo('1.4 JUSTIFICACIÓN', p.proyect_justificacion, y);

    y = ctx.escribirTituloSeccion('2. PERSONAL RESPONSABLE DEL PROYECTO', y);
    const filasInt = (op.integrantes || []).map((i) => [i.funcion, i.cedula, i.nombre, i.institucion, i.correo]);
    y = ctx.tablaBase({
        startY: y,
        head: [['FUNCIÓN', 'CÉDULA', 'NOMBRE COMPLETO', 'CARRERA / INSTITUCIÓN', 'CORREO ELECTRÓNICO']],
        body: filasInt.length ? filasInt : [[{ content: 'Sin integrantes registrados.', colSpan: 5, styles: { halign: 'center' } }]],
    });

    y = ctx.escribirTituloSeccion('3. BENEFICIARIOS DIRECTOS E INDIRECTOS', y);
    const totalBenDir = (op.beneficiarios || []).filter((b) => b.tipo_beneficiario !== 'INDIRECTO').reduce((a, b) => a + Number(b.cantidad || 1), 0);
    const totalBenInd = (op.beneficiarios || []).filter((b) => b.tipo_beneficiario === 'INDIRECTO').reduce((a, b) => a + Number(b.cantidad || 1), 0);
    y = ctx.tablaBase({
        startY: y,
        head: [['TIPO', 'PLANIFICADOS', 'EJECUTADOS / ATENDIDOS']],
        body: [
            ['Directos', p.proyect_total_num_direct ?? 0, totalBenDir],
            ['Indirectos', p.proyect_total_num_indirect ?? 0, totalBenInd],
            [{ content: 'TOTAL', styles: { fontStyle: 'bold' } }, Number(p.proyect_total_num_direct || 0) + Number(p.proyect_total_num_indirect || 0), totalBenDir + totalBenInd],
        ],
    });
    y = ctx.escribirBloqueNarrativo('3.1 SITUACIÓN ACTUAL DE LOS BENEFICIARIOS(AS)', data.variables?.situacion_actual_beneficiarios, y);

    // 4. Actividades ejecutadas y 6. Liquidación presupuestaria en horizontal
    renderMatrizActividades(ctx, data, '4. DESCRIPCIÓN DE LAS ACTIVIDADES REALIZADAS Y 6. LIQUIDACIÓN PRESUPUESTARIA');

    y = ctx.nuevaPagina('portrait');
    y = ctx.escribirBloqueNarrativo('5. VERIFICACIÓN DE RESULTADOS E IMPACTO GENERADO', data.variables?.verificacion_impacto_final, y);
    y = ctx.escribirBloqueNarrativo('7. RECURSOS ENTREGABLES Y 8. CONCLUSIONES Y RECOMENDACIONES', data.variables?.conclusiones_recomendaciones_final, y);
    y = renderCamposManualesRestantes(
        ctx,
        data,
        ['matriz_indicadores_objetivos', 'situacion_actual_beneficiarios', 'verificacion_impacto_final', 'conclusiones_recomendaciones_final'],
        y
    );

    ctx.tablaBase({
        startY: y + 4,
        body: [
            [
                { content: `\n\n....................................\n${op.director_nombre}\nRealizado por: Director(a) de Proyecto`, styles: { halign: 'center' } },
                { content: '\n\n....................................\nRevisado por: Coordinador(a) Vinculación Facultad', styles: { halign: 'center' } },
                { content: '\n\n....................................\nAutorizado por: Decano(a)', styles: { halign: 'center' } },
            ],
            [
                { content: '\n\n....................................\nAutorizado por: Director(a) de Vinculación con la Sociedad', styles: { halign: 'center' } },
                { content: '\n\n....................................\nAutorizado por: Vicerrector(a) de Investigación, Innovación y Posgrado', colSpan: 2, styles: { halign: 'center' } },
            ],
        ],
    });

    // 9. Anexos: Rúbricas de evaluación si existen + Fotografías
    const rubricas = op.evaluaciones_rubrica || [];
    if (rubricas.length > 0) {
        let yRub = ctx.nuevaPagina('portrait');
        yRub = ctx.escribirTituloSeccion('9. ANEXOS - EVALUACIÓN RÚBRICA ESTUDIANTES Y BENEFICIARIOS (ANEXOS 1 Y 2)', yRub);
        const filasRub = rubricas.map((r, idx) => [
            idx + 1,
            r.tipo_evaluacion || 'EVALUACIÓN',
            r.criterio || r.aspecto || '-',
            r.valoracion || r.puntaje || '-',
            r.observaciones || '',
        ]);
        ctx.tablaBase({
            startY: yRub,
            head: [['N°', 'TIPO', 'CRITERIO / INDICADOR', 'VALORACIÓN (1-5)', 'OBSERVACIONES']],
            body: filasRub,
        });
    }

    await renderAnexosFotograficos(ctx, data, 'ANEXO 3: FOTOGRAFÍAS');
}

async function construirAnexo10(ctx, data) {
    let y = ctx.nuevaPagina('portrait');
    const op = data.datos_operativos;
    y = ctx.escribirTituloSeccion('ANEXO 10 - EVALUACIÓN DE IMPACTO DEL PROYECTO', y);

    y = ctx.tablaBase({
        startY: y,
        body: [
            [{ content: 'PROGRAMA:', styles: { fontStyle: 'bold', cellWidth: 45 } }, op.programa_nombre],
            [{ content: 'PROYECTO:', styles: { fontStyle: 'bold' } }, textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre)],
            [{ content: 'PERÍODO ACADÉMICO:', styles: { fontStyle: 'bold' } }, textoSeguro(data.habilitacion.periodo_lectivo)],
        ],
    });

    y = ctx.escribirBloqueNarrativo('1. ARTICULACIÓN CON ASIGNATURAS Y RESULTADOS DE APRENDIZAJE (SÍLABOS)', data.variables?.articulacion_silabos, y);
    y = ctx.escribirBloqueNarrativo('2. CÁLCULO DE POBLACIÓN (N) Y MUESTRA (n)', data.variables?.calculo_muestra, y);
    y = ctx.escribirBloqueNarrativo('3. TABULACIÓN Y ANÁLISIS DE ENCUESTA DE SATISFACCIÓN', data.variables?.analisis_encuesta_impacto, y);
    y = ctx.escribirBloqueNarrativo('4. CONCLUSIONES Y RECOMENDACIONES DE IMPACTO', data.variables?.conclusiones_impacto, y);
    y = renderCamposManualesRestantes(
        ctx,
        data,
        ['articulacion_silabos', 'calculo_muestra', 'analisis_encuesta_impacto', 'conclusiones_impacto'],
        y
    );

    ctx.tablaBase({
        startY: y + 4,
        body: [[
            { content: `\n\n......................................................\n${op.director_nombre}\nDirector(a) de Proyecto de Vinculación`, styles: { halign: 'center' } },
            { content: '\n\n......................................................\nResponsable de Vinculación de Facultad', styles: { halign: 'center' } },
        ]],
    });
}

async function construirAnexo11(ctx, data) {
    let y = ctx.nuevaPagina('portrait');
    const op = data.datos_operativos;
    const { doc, getInfoPagina } = ctx;
    const { w } = getInfoPagina();

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.text('ANEXO 11 - PLANIFICACIÓN Y REGISTRO DE EVENTOS DE CAPACITACIÓN', w / 2, y, { align: 'center' });
    y += 5;
    doc.setFontSize(9.5);
    doc.text('UNIVERSIDAD TÉCNICA LUIS VARGAS TORRES DE ESMERALDAS', w / 2, y, { align: 'center' });
    y += 7;

    const docentesStr = (op.actividades_docentes || []).map((d) => d.nombre).join(', ');
    y = ctx.tablaBase({
        startY: y,
        body: [
            [{ content: 'FACULTAD(ES):', styles: { fontStyle: 'bold', cellWidth: 50 } }, op.facultad_nombre, { content: 'CARRERA(S):', styles: { fontStyle: 'bold', cellWidth: 35 } }, op.carrera_nombre],
            [{ content: 'PERÍODO ACADÉMICO:', styles: { fontStyle: 'bold' } }, textoSeguro(data.habilitacion.periodo_lectivo), { content: 'PLANIFICACIÓN N°:', styles: { fontStyle: 'bold' } }, textoSeguro(data.variables?.numero_capacitacion)],
            [{ content: 'NOMBRE PROYECTO:', styles: { fontStyle: 'bold' } }, { content: textoSeguro(data.proyecto?.proyect_titulo || data.proyecto?.proyect_nombre), colSpan: 3 }],
            [{ content: 'TEMA DE CAPACITACIÓN:', styles: { fontStyle: 'bold' } }, { content: textoSeguro(data.variables?.tema_capacitacion), colSpan: 3 }],
            [{ content: 'OBJETIVO GENERAL:', styles: { fontStyle: 'bold' } }, { content: textoSeguro(data.variables?.objetivo_general_cap), colSpan: 3 }],
            [{ content: 'CAPACITACIÓN DIRIGIDA A:', styles: { fontStyle: 'bold' } }, textoSeguro(data.variables?.capacitacion_dirigida), { content: 'DURACIÓN (HORAS):', styles: { fontStyle: 'bold' } }, textoSeguro(data.variables?.duracion_capacitacion)],
            [{ content: 'N° ESTUDIANTES:', styles: { fontStyle: 'bold' } }, (op.asistencia_estudiantes || []).length, { content: 'INSTRUCTORES:', styles: { fontStyle: 'bold' } }, docentesStr],
            [{ content: 'DIRECTOR(A) PROYECTO:', styles: { fontStyle: 'bold' } }, { content: op.director_nombre, colSpan: 3 }],
        ],
    });

    y = ctx.escribirBloqueNarrativo('CONTENIDOS, ACTIVIDADES, RECURSOS Y EVALUACIÓN', data.variables?.matriz_contenidos_cap, y);
    y = renderCamposManualesRestantes(
        ctx,
        data,
        ['numero_capacitacion', 'tema_capacitacion', 'objetivo_general_cap', 'capacitacion_dirigida', 'duracion_capacitacion', 'matriz_contenidos_cap'],
        y
    );

    y = ctx.escribirTituloSeccion('LISTA DE PARTICIPANTES AL FINALIZAR LA CAPACITACIÓN CON SU RESPECTIVA FIRMA', y);
    const filasPart = (op.beneficiarios || []).map((b, idx) => [
        idx + 1,
        { content: b.nombres_apellidos, styles: { minCellHeight: 7 } },
        b.cedula || '-',
        '',
    ]);
    if (filasPart.length === 0) {
        filasPart.push([{ content: 'Sin participantes registrados.', colSpan: 4, styles: { halign: 'center' } }]);
    }

    ctx.tablaBase({
        startY: y,
        head: [['N°', 'NOMBRES Y APELLIDOS PARTICIPANTE', 'NÚMERO DE CÉDULA', 'FIRMA']],
        body: filasPart,
        columnStyles: {
            0: { halign: 'center', cellWidth: 12 },
            1: { cellWidth: 85 },
            2: { halign: 'center', cellWidth: 40 },
            3: { cellWidth: 45 },
        },
    });
}

async function construirDiagnostico(ctx, data) {
    let y = ctx.nuevaPagina('portrait');
    const op = data.datos_operativos;
    const p = data.proyecto || {};

    y = ctx.escribirTituloSeccion('FORMATO DE DIAGNÓSTICO DE NECESIDADES PARA PROYECTOS DE VINCULACIÓN CON LA SOCIEDAD', y);
    y = ctx.escribirTituloSeccion('1. INFORMACIÓN GENERAL', y);
    y = ctx.tablaBase({
        startY: y,
        body: [
            [{ content: 'Nombre del Proyecto de Vinculación:', styles: { fontStyle: 'bold', cellWidth: 65 } }, textoSeguro(p.proyect_titulo || p.proyect_nombre)],
            [{ content: 'Fecha de Inicio del Diagnóstico:', styles: { fontStyle: 'bold' } }, fmtFecha(data.variables?.fecha_inicio_diagnostico)],
            [{ content: 'Sector o Comunidad Objetivo:', styles: { fontStyle: 'bold' } }, textoSeguro(data.variables?.sector_comunidad)],
            [{ content: 'Facultad / Carrera:', styles: { fontStyle: 'bold' } }, `${op.facultad_nombre} - ${op.carrera_nombre}`],
        ],
    });

    const filasEquipo = (op.integrantes || []).map((i) => [i.funcion, i.cedula, i.nombre, i.institucion, i.correo, '']);
    y = ctx.tablaBase({
        startY: y,
        head: [['FUNCIÓN', 'CÉDULA', 'NOMBRE COMPLETO', 'CARRERA / INSTITUCIÓN', 'CORREO', 'FIRMA']],
        body: filasEquipo.length ? filasEquipo : [[{ content: 'Sin equipo registrado.', colSpan: 6, styles: { halign: 'center' } }]],
    });

    y = ctx.escribirBloqueNarrativo('2. DESCRIPCIÓN DEL CONTEXTO Y DIAGNÓSTICO DEL PROBLEMA', p.proyect_diag_probl || data.variables?.diagnostico_problema, y);
    y = ctx.escribirBloqueNarrativo('CARACTERÍSTICAS SOCIOECONÓMICAS', data.variables?.caracteristicas_socioeconomicas, y);
    y = ctx.escribirBloqueNarrativo('3. IDENTIFICACIÓN DE NECESIDADES SOCIALES, AMBIENTALES Y CULTURALES', data.variables?.identificacion_necesidades, y);
    y = ctx.escribirBloqueNarrativo('4 y 5. ACTORES RELEVANTES Y RECURSOS DISPONIBLES', data.variables?.actores_recursos, y);
    y = ctx.escribirBloqueNarrativo('6. MÉTODOS DE RECOLECCIÓN DE DATOS', data.variables?.metodos_recoleccion, y);
    y = ctx.escribirBloqueNarrativo('7. ANÁLISIS, PRIORIZACIÓN Y VALIDACIÓN DE RESULTADOS', data.variables?.analisis_resultados, y);

    renderCamposManualesRestantes(
        ctx,
        data,
        [
            'fecha_inicio_diagnostico', 'sector_comunidad', 'diagnostico_problema',
            'caracteristicas_socioeconomicas', 'identificacion_necesidades', 'actores_recursos',
            'metodos_recoleccion', 'analisis_resultados',
        ],
        y
    );
}

/**
 * Constructor dinámico universal para cualquier plantilla personalizada creada en el catálogo.
 */
async function construirFormatoDinamico(ctx, data) {
    renderPortada(ctx, data, data.plantilla?.nombre_formato || 'INFORME DE VINCULACIÓN');
    let y = ctx.nuevaPagina('portrait');

    for (const campo of data.campos || []) {
        if (campo.tipo_dato_input === 'tabla_dinamica') {
            if (campo.tabla === 'invi_informe_actividades_seguimiento') {
                renderMatrizActividades(ctx, data, campo.etiqueta);
                y = ctx.nuevaPagina('portrait');
            } else if (campo.tabla === 'invi_informe_asistencia_estudiantes') {
                renderAsistenciaEstudiantes(ctx, data);
                y = ctx.nuevaPagina('portrait');
            } else if (campo.tabla === 'invi_informe_beneficiarios') {
                renderRegistroBeneficiarios(ctx, data);
                y = ctx.nuevaPagina('portrait');
            } else if (campo.tabla === 'invi_informe_evidencias') {
                await renderAnexosFotograficos(ctx, data, campo.etiqueta);
                y = ctx.nuevaPagina('portrait');
            }
        } else if (textoSeguro(campo.valor) !== '') {
            y = ctx.escribirBloqueNarrativo(campo.etiqueta, campo.valor, y);
        }
    }
}

/* ============================================================================
   FUNCIÓN PRINCIPAL EXPORTADA PARA EL FRONTEND
   ============================================================================ */

export async function generarPdfInformeOficial(payload) {
    const ctx = crearContextoPdf(payload.membretes);
    const codigo = String(payload.plantilla?.codigo_formato || '').toUpperCase().trim();

    switch (codigo) {
        case 'ANEXO-07':
            await construirAnexo07(ctx, payload);
            break;
        case 'ANEXO-08':
            await construirAnexo08(ctx, payload);
            break;
        case 'ANEXO-09':
            await construirAnexo09(ctx, payload);
            break;
        case 'ANEXO-10':
            await construirAnexo10(ctx, payload);
            break;
        case 'ANEXO-11':
            await construirAnexo11(ctx, payload);
            break;
        case 'DIAGNOSTICO':
            await construirDiagnostico(ctx, payload);
            break;
        default:
            await construirFormatoDinamico(ctx, payload);
            break;
    }

    const codProy = payload.proyecto?.proyect_cod || payload.proyecto?.proyect_id || 'PROY';
    const idHab = payload.habilitacion?.id_habilitacion || '0';
    const nombreArchivo = `${codigo || 'INFORME'}_${codProy}_HAB${idHab}.pdf`;

    ctx.doc.save(nombreArchivo);
    return nombreArchivo;
}