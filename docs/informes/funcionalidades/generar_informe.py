# -*- coding: utf-8 -*-
"""
Genera el Informe de funcionalidades de Sisprocu (Mesa de partes y gestión de documentos:
legajos, expedientes, documentos y digitalización) en Word, con diagramas de casos de uso.

Uso:  python generar_informe.py
Salida: Informe_Funcionalidades_Sisprocu.docx y diagramas/*.png (misma carpeta).
Requiere: python-docx, Pillow.
"""
import glob
import math
import os
from datetime import date

from PIL import Image, ImageDraw, ImageFont
from docx import Document
from docx.enum.section import WD_ORIENT
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

BASE = os.path.dirname(os.path.abspath(__file__))
DIAG_DIR = os.path.join(BASE, "diagramas")
SALIDA = os.path.join(BASE, "Informe_Funcionalidades_Sisprocu.docx")
FECHA = date(2026, 10, 19)
SISTEMA = "Sisprocu"

# ---------------------------------------------------------------------------
# Actores
# ---------------------------------------------------------------------------
ACTORES = {
    "UR": ("Usuario registrador", "Usuario que crea legajos, expedientes y documentos desde su cuenta. Es el dueño del legajo: solo él lo ve y lo gestiona."),
    "UD": ("Usuario destinatario", "Usuario que recibe un documento en su bandeja. Lo recepciona, lo califica y puede emitir la parte de salida."),
    "AD": ("Administrador", "Lista todos los legajos, cambia su estado con motivo y mantiene los catálogos maestros."),
    "MP": ("Servidor de mesa de partes", "Registra los documentos que ingresan, carga sus PDF y los deriva al área en un cargo."),
    "RA": ("Responsable de área", "Recepciona el cargo, califica cada documento y lo deriva al abogado."),
    "AB": ("Abogado", "Revisa los PDF, gestiona el documento, responde con una parte de salida y luego lo archiva o lo deriva."),
    "UA": ("Usuario autorizado", "Servidor con permiso sobre el legajo según la matriz de acceso por rol que se define en el análisis."),
    "IS": ("Identity Server", "Servicio institucional que autentica a los servidores públicos."),
}
SISTEMAS = {"IS"}
ACTORES_P1 = ["UR", "UD", "AD"]
ACTORES_P2 = ["MP", "RA", "AB", "UA"]

# ---------------------------------------------------------------------------
# Proyecto 1: funcionalidades en operación
# ---------------------------------------------------------------------------
MODULOS_P1 = [
    {
        "titulo": "Catálogos y personal",
        "intro": "Datos maestros que alimentan los formularios de legajo, expediente y documento. Se mantienen desde la "
                 "cuenta del usuario (Catálogos de legajo y Personal) y desde la administración.",
        "izq": ["UR"], "der": ["AD"],
        "casos": [
            ("Mantener catálogos de legajo", ["UR", "AD"], "Distritos judiciales, sedes, órganos jurisdiccionales, especialidades, materias, vías procedimentales, tipo (expediente o caso), áreas de trabajo y cargos."),
            ("Asignar distrito y sede al órgano", ["UR", "AD"], "Cada órgano jurisdiccional pertenece a un distrito judicial y a una sede."),
            ("Asignar especialidad a la materia", ["UR", "AD"], "Cada materia pertenece a una especialidad."),
            ("Registrar personal", ["UR", "AD"], "Código, nombres, DNI, dirección, teléfono, correo, área y cargo."),
            ("Mantener el catálogo de partes", ["AD"], "Persona natural o jurídica, documento, nombres o razón social, dirección, teléfono y correo."),
            ("Activar o desactivar un registro", ["UR", "AD"], "Los registros inactivos dejan de ofrecerse en los formularios."),
        ],
        "reglas": [
            "El identificador de cada registro lo asigna el sistema al guardar; no se escribe un código a mano.",
            "El tipo expediente o caso conserva las siglas EX y CA.",
            "Los estados del trámite son fijos: edición, en trámite, anulado, archivo, en ejecución y acumulado.",
            "Los datos del personal los usan todos los legajos y no se publican.",
        ],
    },
    {
        "titulo": "Legajo",
        "intro": "Carpeta de un proceso de juzgado o de fiscalía. Agrupa los expedientes o casos, las partes y los "
                 "documentos, y guarda el historial de sus cambios.",
        "izq": ["UR"], "der": ["AD"],
        "casos": [
            ("Registrar legajo de juzgado o fiscalía", ["UR"], "Distrito, órgano, especialidad, materia y el personal con su área y cargo. El número se asigna al guardar."),
            ("Registrar el primer expediente o caso", ["UR"], "Nace con el legajo. Expediente: número, año, cuaderno, DJ, dependencia, especialidad y juzgado. Caso: número, año y correlativo."),
            ("Editar legajo", ["UR"], "Actualizar los datos mientras el legajo es del usuario."),
            ("Agregar partes al legajo", ["UR"], "Buscar una parte existente o crearla, e indicar si es demandante o demandada."),
            ("Agregar Poder Judicial como parte", ["UR"], "Atajo para registrar la parte predeterminada."),
            ("Retirar una parte", ["UR"], "Quitar una parte del legajo."),
            ("Anular legajo en trámite", ["UR"], "Exige un motivo de al menos 5 caracteres."),
            ("Ver historial del legajo", ["UR"], "Cambios del legajo y de sus expedientes, con usuario, fecha y motivo."),
            ("Listar todos los legajos", ["AD"], "Filtros por número, tipo y estado, con orden por columna."),
            ("Cambiar estado del legajo", ["AD"], "A en trámite, anulado o en ejecución, con motivo. Si se anula, se anulan sus expedientes."),
        ],
        "reglas": [
            "Numeración automática por año y por tipo: LG/00000001-2026 (juzgado) o LF/00000001-2026 (fiscalía).",
            "El usuario solo ve y gestiona los legajos que creó.",
            "El área y el cargo se completan según el personal elegido; los órganos se listan según el distrito y las materias según la especialidad.",
        ],
    },
    {
        "titulo": "Expedientes y casos",
        "intro": "Desde cada legajo se administran sus expedientes o casos. Uno de ellos queda como predeterminado y "
                 "define el área actual del legajo.",
        "izq": ["UR"], "der": [],
        "casos": [
            ("Listar expedientes y casos del legajo", ["UR"], "Con sus partes y su estado."),
            ("Agregar expediente o caso", ["UR"], "Un legajo de juzgado admite expedientes y casos; uno de fiscalía, solo casos."),
            ("Modificar expediente o caso", ["UR"], "Actualizar sus datos."),
            ("Marcar como predeterminado", ["UR"], "Su área pasa a ser el área actual del legajo."),
            ("Asociar partes al expediente", ["UR"], "Las partes viven en el legajo y se marcan de forma opcional en cada expediente."),
            ("Anular expediente con motivo", ["UR"], "Queda registrado en el historial del legajo."),
        ],
        "reglas": [
            "Solo puede haber un expediente predeterminado por legajo.",
            "El predeterminado no se anula hasta elegir otro.",
        ],
    },
    {
        "titulo": "Registro de documentos y digitalización",
        "intro": "Registro de los documentos de ingreso (PI) y de salida (PS) asociados a un legajo y a un expediente. "
                 "La digitalización es la carga de los archivos PDF y ocurre solo en este registro.",
        "izq": ["UR"], "der": ["UD"],
        "casos": [
            ("Registrar documento de ingreso (PI)", ["UR"], "Tipo, número, año, siglas, sumilla, procedencia, destinatario, fecha de recepción, monto y observación."),
            ("Registrar documento de salida (PS)", ["UR"], "Los mismos datos, sin fecha de recepción."),
            ("Vincular legajo y expediente", ["UR"], "Se elige un legajo propio y uno de sus expedientes, o se confirma el registro sin legajo."),
            ("Elegir el destino del documento", ["UR"], "Personal de destino (el área y el cargo salen de esa persona) y usuario que lo recibe en su bandeja."),
            ("Cargar los PDF (digitalización)", ["UR"], "Hasta 8 archivos PDF de 5 MB cada uno."),
            ("Aplicar el efecto del tipo de documento", ["UR"], "Archivo de legajo, archivo de expediente o ejecución cambian el estado del legajo o del expediente."),
            ("Anular documento en trámite", ["UR"], "Revierte el efecto que el documento produjo en el legajo o el expediente."),
            ("Abrir el PDF del documento", ["UR", "UD"], "Lo abre el dueño del legajo o quien participa en un movimiento del documento."),
        ],
        "reglas": [
            "Numeración automática por año: PI/00000001-2026 o PS/00000001-2026.",
            "Al guardar, el documento entra a la bandeja del usuario de destino en estado registrado.",
            "Un archivo de legajo pasa el legajo y sus expedientes en trámite a archivo; un archivo de expediente archiva solo ese expediente.",
            "Una ejecución pasa el legajo a ejecución y el usuario elige si aplica a todos los expedientes o solo al seleccionado.",
            "Los tipos archivo de expediente y ejecución exigen expediente; el archivo de legajo exige legajo.",
            "La salida, la calificación y la emisión no cargan archivos.",
        ],
    },
    {
        "titulo": "Bandeja de documentos",
        "intro": "Lista los documentos que el usuario creó o que le enviaron, con su estado de trámite. Desde aquí se "
                 "recepciona, se califica y se emite la parte de salida.",
        "izq": ["UD"], "der": ["UR"],
        "casos": [
            ("Filtrar la bandeja por estado", ["UD", "UR"], "Registrado, enviado, en bandeja y concluido."),
            ("Recepcionar un documento enviado", ["UD"], "El documento pasa a «en bandeja» y queda la fecha de recepción."),
            ("Asociar legajo y expediente", ["UD"], "Si el documento llegó sin legajo, se asocia uno propio antes de calificar."),
            ("Calificar el documento", ["UD"], "Hasta 3 calificaciones, fecha, días de plazo (el sistema calcula la fecha límite) y sumilla."),
            ("Emitir la parte de salida", ["UD"], "Crea un PS de gestión hacia otro usuario, ligado al legajo y expediente del documento."),
        ],
        "reglas": [
            "Solo se recepciona un documento en estado enviado.",
            "Solo se califica o emite un documento en trámite que está en la bandeja del usuario.",
            "Cada documento admite un único pronunciamiento (parte de salida).",
            "Al emitir, el movimiento original queda concluido si el destino es el mismo usuario, o enviado si es otro.",
        ],
    },
    {
        "titulo": "Consulta de legajos",
        "intro": "Búsqueda entre los legajos del usuario para ver sus datos, expedientes, partes y documentos.",
        "izq": ["UR"], "der": [],
        "casos": [
            ("Buscar por número de legajo", ["UR"], "Mínimo 2 caracteres."),
            ("Buscar por expediente", ["UR"], "Número de expediente o caso."),
            ("Buscar por parte", ["UR"], "Nombre o documento de la parte."),
            ("Ver datos, expedientes y partes", ["UR"], "Ficha completa del legajo."),
            ("Ver documentos del expediente", ["UR"], "Documentos no anulados del expediente elegido, con acceso a sus PDF."),
        ],
        "reglas": [
            "La consulta solo devuelve legajos del propio usuario.",
            "Los documentos anulados no se muestran en la consulta.",
        ],
    },
]

VISTA_P1 = [
    ("Mantener catálogos y personal", ["UR", "AD"]),
    ("Registrar y gestionar legajos y partes", ["UR"]),
    ("Gestionar expedientes y casos", ["UR"]),
    ("Registrar documentos y cargar sus PDF", ["UR"]),
    ("Recepcionar, calificar y emitir en la bandeja", ["UD"]),
    ("Consultar legajos y documentos", ["UR"]),
    ("Cambiar estado del legajo", ["AD"]),
]

ESTADOS_LEGAJO = [
    ("Edición", "Registro en preparación."),
    ("En trámite", "Estado normal de trabajo. Solo en este estado se anula un legajo o un documento."),
    ("Anulado", "Se anuló con motivo; al anularse el legajo se anulan sus expedientes."),
    ("Archivo", "Lo produce un documento de archivo de legajo o de expediente."),
    ("En ejecución", "Lo produce un documento de ejecución o el administrador."),
    ("Acumulado", "Legajo acumulado a otro."),
]
ESTADOS_BANDEJA = [
    ("Registrado", "El documento se guardó y está en la bandeja del destinatario, sin recepcionar."),
    ("Enviado", "Se emitió hacia otro usuario y espera su recepción."),
    ("En bandeja", "El destinatario lo recepcionó o lo calificó; está en gestión."),
    ("Concluido", "El movimiento terminó."),
]

# ---------------------------------------------------------------------------
# Proyecto 2: funcionalidades propuestas
# ---------------------------------------------------------------------------
MODULOS_P2 = [
    {
        "titulo": "Circuito de mesa de partes",
        "intro": "Ordena el trámite desde la recepción hasta la respuesta: mesa de partes registra y digitaliza, deriva "
                 "varios documentos juntos en un cargo, el responsable de área califica y deriva al abogado, y el "
                 "abogado responde, archiva o deriva.",
        "izq": ["MP"], "der": ["RA", "AB"],
        "casos": [
            ("Registrar documento de ingreso", ["MP"], "Tipo, número, año, sumilla, procedencia y destinatario."),
            ("Cargar los PDF al registrar", ["MP"], "Única etapa en la que se cargan archivos."),
            ("Asociar al expediente por número", ["MP"], "Si el documento trae el número de expediente y existe, se asocia solo al expediente y al legajo; si no, queda pendiente de asociación."),
            ("Derivar varios documentos en un cargo", ["MP"], "El cargo lista los documentos derivados al usuario responsable del área."),
            ("Verificar la recepción del cargo", ["MP", "RA"], "Quien registró y quien recibe ven la misma lista."),
            ("Calificar el documento", ["RA"], "Califica cada documento del cargo."),
            ("Derivar al abogado", ["RA"], "Para que gestione según la calificación."),
            ("Revisar los PDF y gestionar", ["AB"], "Abre los PDF cargados en el registro."),
            ("Responder con parte de salida (PS)", ["AB"], "PS con número propio, asociado al documento recibido; el documento queda respondido."),
            ("Archivar o derivar a otra persona", ["AB"], "Archivado, sale de la bandeja activa."),
            ("Consultar lo trabajado", ["RA", "AB"], "Documentos archivados o concluidos."),
            ("Ver historial del documento", ["MP", "RA", "AB"], "Quién lo registró, quién lo recibió, cada derivación y sus fechas."),
        ],
        "reglas": [
            "Cada paso del circuito queda en el historial del documento y en el log de auditoría.",
            "La derivación, la calificación y la emisión de la salida no cargan archivos.",
            "Un documento archivado no aparece en la bandeja activa, pero sí en lo trabajado.",
        ],
    },
    {
        "titulo": "Legajo, expediente, consultas y reportes",
        "intro": "Se migran las reglas actuales del legajo y del expediente, se amplía la consulta y se agregan reportes "
                 "y estadísticas. El acceso se hace con la cuenta institucional del servidor.",
        "izq": ["UA"], "der": ["IS"],
        "casos": [
            ("Iniciar sesión con la cuenta institucional", ["UA", "IS"], "Autenticación en el Identity Server; el rol lo decide el servidor."),
            ("Abrir legajo con su primer expediente", ["UA"], "El número se asigna al guardar."),
            ("Registrar partes del legajo", ["UA"], "Nombre y documento de identidad se protegen como datos confidenciales."),
            ("Gestionar expedientes", ["UA"], "Uno predeterminado y partes marcadas de forma opcional."),
            ("Anular legajo, expediente o documento", ["UA"], "Con motivo, escrito en el historial."),
            ("Consultar legajo completo", ["UA"], "Expedientes, partes y documentos digitalizados."),
            ("Emitir reporte de carga procesal", ["UA"], "Con el mismo control de identidad que el resto del sistema."),
            ("Emitir reporte de registro de documentos", ["UA"], "Documentos registrados por periodo y estado."),
            ("Ver estadísticas", ["UA"], "Del legajo, de los expedientes y del registro de documentos."),
        ],
        "reglas": [
            "Se conservan: numeración del legajo al guardar, primer expediente con el legajo, un expediente predeterminado, PI y PS con correlativo anual, estados de bandeja y calificación con plazo.",
            "En listados y reportes el documento de identidad de las partes no se muestra en claro.",
            "Los legajos, expedientes, partes, documentos y PDF del sistema actual se cargan en el nuevo, con cuadre de cantidades.",
        ],
    },
]

DIGITALIZACION_P2 = [
    "El archivo que se carga es PDF: hasta 8 archivos de 5 MB cada uno (tope configurable, a confirmar según el volumen del puesto).",
    "Cada archivo guarda el nombre original, el orden, el usuario, la fecha de carga y una huella digital (SHA-512) que permite comprobar que no fue alterado.",
    "Los PDF están disponibles para quien tiene el cargo, la bandeja o la consulta del legajo.",
    "Abrir un PDF exige sesión válida y permiso sobre el legajo o la bandeja; cada descarga queda registrada.",
    "La ruta física del archivo no se muestra al usuario.",
]

COMPARACION = [
    ("Mesa de partes", "El ingreso se registra en la pantalla Documentos de la cuenta.", "Puesto de mesa de partes con registro, digitalización, cargo y derivación."),
    ("Digitalización", "Los PDF se cargan solo al registrar el documento.", "Se mantiene: solo al registrar el documento."),
    ("Asociación al expediente", "Se eligen el legajo y el expediente a mano.", "Si el documento trae el número y el expediente existe, se asocia solo."),
    ("Derivación de varios documentos", "Cada documento se envía solo, al guardarlo.", "Mesa de partes deriva varios juntos en un cargo que ambos verifican."),
    ("Historial del documento", "Queda el primer envío, sin la cadena de reenvíos.", "Registro, recepción, cada derivación y sus fechas, visibles en el documento."),
    ("Roles", "Quien recibe puede calificar y emitir.", "El responsable de área califica y deriva; el abogado responde, archiva o deriva."),
    ("Archivo del documento", "Anular oculta el documento en la consulta; no existe «lo trabajado».", "Archivar lo saca de la bandeja activa y lo deja en lo trabajado."),
    ("Reportes", "No hay reportes.", "Carga procesal, registro de documentos y estadísticas."),
    ("Acceso", "Sesión de la cuenta del usuario o del administrador.", "Cuenta institucional del servidor público (Identity Server)."),
]

GLOSARIO = [
    ("Legajo", "Carpeta de un proceso de juzgado (LG) o de fiscalía (LF) que agrupa expedientes o casos, partes y documentos."),
    ("Expediente", "Proceso judicial ligado al legajo: número, año, cuaderno, DJ, dependencia, especialidad y juzgado."),
    ("Caso", "Proceso fiscal ligado al legajo: número, año y correlativo."),
    ("Expediente predeterminado", "El expediente principal del legajo; su área es el área actual del legajo."),
    ("Parte", "Persona natural o jurídica que interviene en el proceso, como demandante o demandada."),
    ("PI", "Parte de ingreso: documento que entra al trámite."),
    ("PS", "Parte de salida: documento que sale o responde a uno recibido."),
    ("Bandeja", "Lista de documentos que el usuario creó o recibió, con su estado."),
    ("Movimiento", "Cada envío de un documento de un usuario a otro."),
    ("Calificación", "Clasificación que el receptor asigna al documento, con fecha y plazo."),
    ("Pronunciamiento", "Parte de salida emitida en respuesta a un documento; cada documento admite uno."),
    ("Cargo", "Constancia que lista los documentos derivados juntos por mesa de partes (propuesta)."),
    ("Lo trabajado", "Vista de los documentos archivados o concluidos (propuesta)."),
    ("Digitalización", "Carga de los archivos PDF del documento, solo al registrarlo."),
    ("Mesa de partes", "Puesto que recibe y registra los documentos que ingresan."),
]

# ---------------------------------------------------------------------------
# Dibujo de diagramas
# ---------------------------------------------------------------------------
SS = 2
FONT_DIR = r"C:\Windows\Fonts"
C_LINE = (91, 107, 127)
C_UC_FILL = (227, 238, 250)
C_UC_LINE = (44, 95, 143)
C_UC2_FILL = (232, 245, 233)
C_UC2_LINE = (46, 125, 50)
C_TEXT = (27, 43, 58)
C_BOUND_FILL = (247, 249, 252)
C_BOUND_LINE = (52, 73, 94)
C_ACTOR = (34, 49, 63)
C_SYS_FILL = (255, 244, 224)
C_SYS_LINE = (185, 119, 14)
C_ADMIN = (142, 68, 173)


def fuente(size, bold=False, italic=False):
    nombre = "segoeuib.ttf" if bold else ("segoeuii.ttf" if italic else "segoeui.ttf")
    return ImageFont.truetype(os.path.join(FONT_DIR, nombre), int(size * SS))


def envolver(texto, fnt, ancho):
    palabras, lineas, actual = texto.split(), [], ""
    for p in palabras:
        prueba = (actual + " " + p).strip()
        if fnt.getlength(prueba) / SS <= ancho or not actual:
            actual = prueba
        else:
            lineas.append(actual)
            actual = p
    if actual:
        lineas.append(actual)
    return lineas


class Lienzo:
    def __init__(self, w, h):
        self.w, self.h = int(w), int(h)
        self.im = Image.new("RGB", (self.w * SS, self.h * SS), "white")
        self.d = ImageDraw.Draw(self.im)

    def linea(self, pts, color=C_LINE, ancho=2.2):
        self.d.line([(x * SS, y * SS) for x, y in pts], fill=color, width=int(ancho * SS))

    def elipse(self, caja, relleno, borde, ancho=2.5):
        self.d.ellipse([v * SS for v in caja], fill=relleno, outline=borde, width=int(ancho * SS))

    def rect(self, caja, relleno, borde, ancho=2.5, radio=18):
        self.d.rounded_rectangle([v * SS for v in caja], radius=radio * SS, fill=relleno, outline=borde, width=int(ancho * SS))

    def textos(self, cx, cy, lineas, fnt, color=C_TEXT, alto_linea=34):
        y0 = cy - alto_linea * len(lineas) / 2 + alto_linea / 2
        for i, ln in enumerate(lineas):
            self.d.text((cx * SS, (y0 + i * alto_linea) * SS), ln, font=fnt, fill=color, anchor="mm")

    def texto_izq(self, x, y, txt, fnt, color=C_TEXT):
        self.d.text((x * SS, y * SS), txt, font=fnt, fill=color, anchor="lm")

    def guardar(self, ruta):
        self.im.resize((self.w, self.h), Image.LANCZOS).save(ruta, dpi=(300, 300))


def color_actor(clave):
    return C_ADMIN if clave == "AD" else C_ACTOR


def dibujar_actor(lz, clave, x, y):
    nombre = ACTORES[clave][0]
    if clave in SISTEMAS:
        f_est = fuente(20, italic=True)
        f_nom = fuente(23, bold=True)
        lineas = envolver(nombre, f_nom, 200)
        alto = 60 + 30 * len(lineas)
        lz.rect((x - 125, y - alto / 2, x + 125, y + alto / 2), C_SYS_FILL, C_SYS_LINE, 2.5, 10)
        lz.textos(x, y - alto / 2 + 26, ["«sistema externo»"], f_est, C_SYS_LINE, 28)
        lz.textos(x, y + 14, lineas, f_nom, C_TEXT, 30)
        return alto / 2
    color = color_actor(clave)
    lz.d.ellipse([(x - 22) * SS, (y - 97) * SS, (x + 22) * SS, (y - 53) * SS], outline=color, width=4 * SS, fill="white")
    lz.linea([(x, y - 53), (x, y + 10)], color, 4)
    lz.linea([(x - 40, y - 30), (x + 40, y - 30)], color, 4)
    lz.linea([(x, y + 10), (x - 32, y + 62)], color, 4)
    lz.linea([(x, y + 10), (x + 32, y + 62)], color, 4)
    f_nom = fuente(24, bold=True)
    lineas = envolver(nombre, f_nom, 250)
    lz.textos(x, y + 92 + 16 * (len(lineas) - 1), lineas, f_nom, color, 32)
    return 92 + 32 * len(lineas)


def punto_actor(clave, x, y, lado):
    if clave in SISTEMAS:
        return (x + 125, y) if lado == "izq" else (x - 125, y)
    return (x + 48, y - 30) if lado == "izq" else (x - 48, y - 30)


def ubicar_actores(claves, casos, layout, y_min, gap):
    ys = []
    for k in claves:
        vinculados = [layout[i][1] for i, c in enumerate(casos) if k in c[1]]
        ys.append(sum(vinculados) / len(vinculados) if vinculados else y_min)
    orden = sorted(range(len(claves)), key=lambda i: ys[i])
    pos, prev = [0] * len(claves), None
    for i in orden:
        v = max(ys[i], y_min) if prev is None else max(ys[i], prev + gap)
        pos[i] = v
        prev = v
    return pos


def diagrama_casos_uso(ruta, titulo, izq, der, casos, propuesta=False):
    W = 2000
    x_izq, x_der = 190, W - 190
    bx0 = 380
    bx1 = W - 380 if der else W - 80
    top = 40
    cx = (bx0 + bx1) / 2
    uc_w = min(720, bx1 - bx0 - 120)
    f_uc = fuente(26)
    gap = 270
    envueltos = [envolver(c[0], f_uc, uc_w - 150) for c in casos]
    alturas = [max(96, 34 * len(l) + 50) for l in envueltos]
    necesario = (max(len(izq), len(der)) - 1) * gap + 330
    sep = max(30, (necesario - sum(alturas)) / max(1, len(casos) - 1))
    layout, y = [], top + 120
    for lineas, h in zip(envueltos, alturas):
        layout.append((cx, y + h / 2, uc_w, h, lineas))
        y += h + sep
    bottom = y - sep + 40

    pos_i = ubicar_actores(izq, casos, layout, top + 160, gap)
    pos_d = ubicar_actores(der, casos, layout, top + 160, gap)
    max_actor = max(pos_i + pos_d + [0]) + 200
    H = max(bottom, max_actor) + 40
    bottom = max(bottom, max_actor - 40)

    relleno, borde = (C_UC2_FILL, C_UC2_LINE) if propuesta else (C_UC_FILL, C_UC_LINE)
    lz = Lienzo(W, H)
    lz.rect((bx0, top, bx1, bottom), C_BOUND_FILL, C_BOUND_LINE, 3, 22)
    lz.texto_izq(bx0 + 30, top + 48, f"{SISTEMA} — {titulo}", fuente(28, bold=True), C_BOUND_LINE)

    for lado, claves, xs, pos in (("izq", izq, x_izq, pos_i), ("der", der, x_der, pos_d)):
        for k, ay in zip(claves, pos):
            px, py = punto_actor(k, xs, ay, lado)
            for i, c in enumerate(casos):
                if k in c[1]:
                    ucx, ucy, w, h, _ = layout[i]
                    ex = ucx - w / 2 if lado == "izq" else ucx + w / 2
                    lz.linea([(px, py), (ex, ucy)], C_ADMIN if k == "AD" else C_LINE)

    for (ucx, ucy, w, h, lineas) in layout:
        lz.elipse((ucx - w / 2, ucy - h / 2, ucx + w / 2, ucy + h / 2), relleno, borde)
        lz.textos(ucx, ucy, lineas, f_uc, C_TEXT, 34)

    for k, ay in zip(izq, pos_i):
        dibujar_actor(lz, k, x_izq, ay)
    for k, ay in zip(der, pos_d):
        dibujar_actor(lz, k, x_der, ay)
    lz.guardar(ruta)


def diagrama_actores(ruta):
    W, H = 2000, 820
    lz = Lienzo(W, H)
    lz.texto_izq(40, 40, f"{SISTEMA} — Actores", fuente(28, bold=True), C_BOUND_LINE)
    grupos = [
        ("Sistema actual (Proyecto 1)", (40, 100, 900, 780), ACTORES_P1, C_UC_LINE),
        ("Propuesta de migración (Proyecto 2)", (940, 100, 1960, 780), ACTORES_P2 + ["IS"], C_UC2_LINE),
    ]
    for titulo, (x0, y0, x1, y1), claves, color in grupos:
        lz.rect((x0, y0, x1, y1), C_BOUND_FILL, color, 3, 18)
        lz.textos((x0 + x1) / 2, y0 + 45, [titulo], fuente(26, bold=True), color)
        humanos = [k for k in claves if k not in SISTEMAS]
        paso = (x1 - x0) / len(humanos)
        for i, k in enumerate(humanos):
            dibujar_actor(lz, k, x0 + paso * (i + 0.5), y0 + 260)
        for k in [k for k in claves if k in SISTEMAS]:
            dibujar_actor(lz, k, (x0 + x1) / 2, y1 - 110)
    lz.guardar(ruta)


# ---------------------------------------------------------------------------
# Utilidades Word
# ---------------------------------------------------------------------------
AZUL = RGBColor(0x1F, 0x3A, 0x5F)
AZUL_HEX = "1F3A5F"
VERDE_HEX = "2E7D32"


def sombrear(celda, hex_color):
    tcPr = celda._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:val"), "clear")
    shd.set(qn("w:color"), "auto")
    shd.set(qn("w:fill"), hex_color)
    tcPr.append(shd)


def repetir_encabezado(fila):
    trPr = fila._tr.get_or_add_trPr()
    el = OxmlElement("w:tblHeader")
    el.set(qn("w:val"), "true")
    trPr.append(el)


def campo(parrafo, instruccion, texto_previo=""):
    run = parrafo.add_run()
    for tipo, extra in (("begin", None), ("instr", instruccion), ("separate", None), ("text", texto_previo), ("end", None)):
        if tipo == "instr":
            it = OxmlElement("w:instrText")
            it.set(qn("xml:space"), "preserve")
            it.text = extra
            run._r.append(it)
        elif tipo == "text":
            t = OxmlElement("w:t")
            t.text = extra
            run._r.append(t)
        else:
            fc = OxmlElement("w:fldChar")
            fc.set(qn("w:fldCharType"), tipo)
            run._r.append(fc)


def tabla(doc, encabezados, filas, anchos_cm, tam=9.5, centrar_desde=None, color=AZUL_HEX):
    t = doc.add_table(rows=1, cols=len(encabezados))
    t.style = "Table Grid"
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    for i, h in enumerate(encabezados):
        c = t.rows[0].cells[i]
        c.text = ""
        r = c.paragraphs[0].add_run(h)
        r.bold = True
        r.font.size = Pt(tam)
        r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
        sombrear(c, color)
    repetir_encabezado(t.rows[0])
    for n, fila in enumerate(filas):
        celdas = t.add_row().cells
        for i, v in enumerate(fila):
            celdas[i].text = ""
            p = celdas[i].paragraphs[0]
            r = p.add_run(str(v))
            r.font.size = Pt(tam)
            if centrar_desde is not None and i >= centrar_desde:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            if n % 2 == 1:
                sombrear(celdas[i], "EEF3F9")
    for fila in t.rows:
        for i, w in enumerate(anchos_cm):
            fila.cells[i].width = Cm(w)
    doc.add_paragraph()
    return t


class Figuras:
    n = 0


def figura(doc, ruta, leyenda, ancho_cm=16):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run().add_picture(ruta, width=Cm(ancho_cm))
    Figuras.n += 1
    c = doc.add_paragraph()
    c.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = c.add_run(f"Figura {Figuras.n}. {leyenda}")
    r.italic = True
    r.font.size = Pt(9.5)
    r.font.color.rgb = RGBColor(0x55, 0x55, 0x55)


def nombres(claves):
    return ", ".join(ACTORES[k][0] for k in claves)


def salto(doc):
    doc.add_paragraph().add_run().add_break(WD_BREAK.PAGE)


def vinetas(doc, items):
    for it in items:
        doc.add_paragraph(it, style="List Bullet")


def configurar(doc):
    normal = doc.styles["Normal"]
    normal.font.name = "Calibri"
    normal.font.size = Pt(11)
    normal.element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    normal.paragraph_format.space_after = Pt(6)
    for nombre, tam in (("Heading 1", 18), ("Heading 2", 14), ("Heading 3", 12)):
        st = doc.styles[nombre]
        st.font.name = "Calibri"
        st.font.size = Pt(tam)
        st.font.color.rgb = AZUL
        st.font.bold = True
        st.element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        st.element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    upd = OxmlElement("w:updateFields")
    upd.set(qn("w:val"), "true")
    doc.settings.element.append(upd)

    sec = doc.sections[0]
    sec.page_width, sec.page_height = Cm(21), Cm(29.7)
    sec.orientation = WD_ORIENT.PORTRAIT
    sec.left_margin = sec.right_margin = Cm(2.5)
    sec.top_margin = sec.bottom_margin = Cm(2.2)
    sec.different_first_page_header_footer = True
    hp = sec.header.paragraphs[0]
    hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    r = hp.add_run("Sistema Sisprocu — Informe de funcionalidades")
    r.font.size = Pt(9)
    r.font.color.rgb = RGBColor(0x77, 0x77, 0x77)
    fp = sec.footer.paragraphs[0]
    fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
    fp.add_run("Página ").font.size = Pt(9)
    campo(fp, "PAGE", "1")


def portada(doc):
    for _ in range(5):
        doc.add_paragraph()
    for texto, tam, negrita, cursiva in (
        ("SISTEMA SISPROCU", 30, True, False),
        ("INFORME DE FUNCIONALIDADES", 22, True, False),
        ("Mesa de partes y gestión de documentos", 16, False, False),
        ("Legajos, expedientes, documentos y digitalización", 14, False, True),
    ):
        p = doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        r = p.add_run(texto)
        r.bold, r.italic = negrita, cursiva
        r.font.size = Pt(tam)
        r.font.color.rgb = AZUL
    for _ in range(8):
        doc.add_paragraph()
    meses = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto",
             "septiembre", "octubre", "noviembre", "diciembre"]
    for linea in ("Proyecto 1. Funcionalidades en operación (PHP y MySQL)",
                  "Proyecto 2. Funcionalidades propuestas para la migración (Java, Angular y Oracle)",
                  "Versión del documento: 1.0",
                  f"Fecha: {FECHA.day} de {meses[FECHA.month - 1]} de {FECHA.year}"):
        p = doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.add_run(linea).font.size = Pt(11.5)
    salto(doc)


def seccion_modulos(doc, numero, modulos, prefijo_fig, propuesta):
    for i, m in enumerate(modulos, 1):
        if i > 1:
            salto(doc)
        doc.add_heading(f"{numero}.{i + (1 if propuesta else 0)} {m['titulo']}", level=2)
        doc.add_paragraph(m["intro"])
        p = doc.add_paragraph()
        p.add_run("Actores: ").bold = True
        p.add_run(nombres(m["izq"] + m["der"]) + ".")
        ruta = os.path.join(DIAG_DIR, f"{prefijo_fig}_{i:02d}.png")
        diagrama_casos_uso(ruta, m["titulo"], m["izq"], m["der"], m["casos"], propuesta)
        figura(doc, ruta, f"Casos de uso — {m['titulo']}{' (propuesta)' if propuesta else ''}.")
        doc.add_heading("Funcionalidades", level=3)
        tabla(doc, ["Funcionalidad", "Quién participa", "Descripción"],
              [(c[0], nombres(c[1]), c[2]) for c in m["casos"]], [4.6, 3.4, 8.0],
              color=VERDE_HEX if propuesta else AZUL_HEX)
        doc.add_heading("Reglas y condiciones", level=3)
        vinetas(doc, m["reglas"])


def matriz(doc, modulos, claves, color):
    filas = []
    for m in modulos:
        for c in m["casos"]:
            if not any(k in claves for k in c[1]):
                continue
            filas.append([m["titulo"], c[0]] + ["✓" if k in c[1] else "" for k in claves])
    anchos = [3.6, 7.6 - 0.3 * len(claves)] + [(4.8 + 0.3 * len(claves)) / len(claves)] * len(claves)
    tabla(doc, ["Módulo", "Funcionalidad"] + [ACTORES[k][0] for k in claves], filas, anchos, tam=8.5,
          centrar_desde=2, color=color)


# ---------------------------------------------------------------------------
# Documento
# ---------------------------------------------------------------------------
def construir():
    os.makedirs(DIAG_DIR, exist_ok=True)
    for viejo in glob.glob(os.path.join(DIAG_DIR, "*.png")):
        os.remove(viejo)

    doc = Document()
    configurar(doc)
    portada(doc)

    doc.add_heading("Contenido", level=1)
    campo(doc.add_paragraph(), 'TOC \\o "1-3" \\h \\z \\u',
          "Si el índice no aparece, haz clic derecho aquí y elige «Actualizar campo».")
    salto(doc)

    # 1. Introducción
    doc.add_heading("1. Introducción", level=1)
    doc.add_heading("1.1 Objetivo", level=2)
    doc.add_paragraph(
        "Este informe describe las funcionalidades del sistema Sisprocu en el dominio de mesa de partes y gestión de "
        "documentos: el legajo, sus expedientes, los documentos y la digitalización. Para cada módulo indica qué se "
        "puede hacer, quién lo hace y las reglas que aplica, con un diagrama de casos de uso.")
    doc.add_heading("1.2 Alcance", level=2)
    doc.add_paragraph("El informe se divide en dos partes, en línea con la propuesta técnica del sistema:")
    vinetas(doc, [
        "Proyecto 1: las funcionalidades que ya están en operación en Sisprocu (cuenta del usuario y dos pantallas de administración).",
        "Proyecto 2: las funcionalidades que se proponen para la nueva aplicación: el circuito de mesa de partes, los nuevos roles, los reportes y las estadísticas.",
    ])
    doc.add_paragraph(
        "Para este informe, la digitalización es la carga de los archivos PDF digitales del documento y ocurre solo "
        "al registrarlo. La derivación, la calificación y la emisión de la salida no cargan archivos.")
    doc.add_heading("1.3 Cómo leer los diagramas", level=2)
    vinetas(doc, [
        "Figura humana: actor, es decir, la persona que usa el sistema. En morado, el administrador.",
        "Recuadro naranja «sistema externo»: servicio que participa sin ser una persona (Identity Server).",
        "Óvalo: caso de uso, una acción concreta en el sistema. Azul: en operación (Proyecto 1). Verde: propuesto (Proyecto 2).",
        "Rectángulo grande: límite del módulo.",
        "Línea: el actor participa en ese caso de uso.",
    ])

    # 2. Actores
    doc.add_heading("2. Actores", level=1)
    doc.add_paragraph(
        "En el sistema actual los roles se derivan de quién creó el legajo y de a quién se envió cada documento. "
        "La propuesta define roles de puesto: mesa de partes, responsable de área y abogado.")
    tabla(doc, ["Actor", "Proyecto", "Descripción"],
          [(ACTORES[k][0], "1" if k in ACTORES_P1 else "2", ACTORES[k][1]) for k in ACTORES_P1 + ACTORES_P2 + ["IS"]],
          [4.2, 1.8, 10])
    ruta = os.path.join(DIAG_DIR, "00_actores.png")
    diagrama_actores(ruta)
    figura(doc, ruta, "Actores del sistema actual y de la propuesta.")

    # 3. Vista general
    salto(doc)
    doc.add_heading("3. Vista general del sistema actual", level=1)
    doc.add_paragraph(
        "El siguiente diagrama resume lo que hoy hace cada actor en el dominio. El detalle está en la sección 4.")
    ruta = os.path.join(DIAG_DIR, "01_vista_general.png")
    diagrama_casos_uso(ruta, "Vista general (sistema actual)", ["UR", "UD"], ["AD"], VISTA_P1)
    figura(doc, ruta, "Vista general de casos de uso del sistema actual.")

    # 4. Proyecto 1
    salto(doc)
    doc.add_heading("4. Proyecto 1. Funcionalidades en operación", level=1)
    doc.add_paragraph(
        "Funciones que el sistema ya ofrece en la cuenta del usuario (Legajos, Expedientes y casos, Documentos, "
        "Bandeja de documentos, Consulta de legajos, Catálogos de legajo y Personal) y en la administración "
        "(listado de legajos y catálogos).")
    seccion_modulos(doc, 4, MODULOS_P1, "02_p1", propuesta=False)
    salto(doc)
    doc.add_heading(f"4.{len(MODULOS_P1) + 1} Estados", level=2)
    doc.add_heading("Estados del legajo y del expediente", level=3)
    tabla(doc, ["Estado", "Significado"], ESTADOS_LEGAJO, [4, 12])
    doc.add_heading("Estados del documento en la bandeja", level=3)
    tabla(doc, ["Estado", "Significado"], ESTADOS_BANDEJA, [4, 12])

    # 5. Proyecto 2
    salto(doc)
    doc.add_heading("5. Proyecto 2. Funcionalidades propuestas", level=1)
    doc.add_heading("5.1 Qué cambia", level=2)
    doc.add_paragraph(
        "La propuesta mantiene las reglas del legajo, del expediente y del documento, y agrega un puesto de mesa de "
        "partes como puerta de entrada, la derivación de varios documentos en un cargo, los roles de responsable de "
        "área y de abogado, el historial completo del documento, la vista de lo trabajado, reportes y estadísticas. "
        "El acceso pasa a la cuenta institucional del servidor público.")
    seccion_modulos(doc, 5, MODULOS_P2, "03_p2", propuesta=True)
    salto(doc)
    doc.add_heading(f"5.{len(MODULOS_P2) + 2} Digitalización", level=2)
    doc.add_paragraph("Reglas de la carga de PDF que se proponen:")
    vinetas(doc, DIGITALIZACION_P2)

    # 6. Comparación
    salto(doc)
    doc.add_heading("6. Comparación entre el sistema actual y la propuesta", level=1)
    tabla(doc, ["Tema", "Sistema actual (Proyecto 1)", "Propuesta (Proyecto 2)"], COMPARACION, [3.6, 6.2, 6.2])

    # 7. Matrices
    doc.add_heading("7. Matriz de permisos", level=1)
    doc.add_paragraph("Se marca con ✓ el actor que realiza cada funcionalidad.")
    doc.add_heading("7.1 Sistema actual", level=2)
    matriz(doc, MODULOS_P1, ACTORES_P1, AZUL_HEX)
    doc.add_heading("7.2 Propuesta", level=2)
    matriz(doc, MODULOS_P2, ACTORES_P2, VERDE_HEX)

    # 8. Glosario
    salto(doc)
    doc.add_heading("8. Glosario", level=1)
    tabla(doc, ["Término", "Significado"], GLOSARIO, [4.5, 11.5])
    nota = doc.add_paragraph()
    r = nota.add_run(
        "Las funcionalidades del Proyecto 2 son una propuesta: los roles y permisos definitivos se fijan en la matriz "
        "de acceso por rol durante el análisis.")
    r.italic = True
    r.font.size = Pt(9.5)

    doc.save(SALIDA)
    return SALIDA, Figuras.n


if __name__ == "__main__":
    salida, n = construir()
    print("OK", os.path.basename(salida), "figuras:", n)
