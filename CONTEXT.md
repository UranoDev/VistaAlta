# urge

Sitio de la Mesa Directiva de Vista Alta, con dos mitades que conviene no confundir.

La **rendición de cuentas** hacia la Asamblea: publica la propuesta del periodo, las
actividades realizadas y el reporte financiero, y pide a los propietarios el
comprobante de depósito de la administración pasada. Se lee sin identificarse — ahí
el sitio se dirige al Colono, no lo registra.

El **control de cuotas**: el padrón de unidades, lo que cada una debe mes con mes, y
los recibos de lo que se cobra. Aquí sí hay cuentas, sesión y dinero, y el Colono sí
es una entidad del sistema.

## Language

**Asamblea**:
La reunión de colonos ante la que la Mesa Directiva presenta y somete a
consideración su propuesta y su rendición de cuentas. Es el evento al que apunta
cada edición del sitio.
_Avoid_: Junta, reunión de vecinos

**Mesa Directiva**:
El órgano de colonos que administra el fraccionamiento y publica en este sitio. Es
quien redacta todo lo que se publica y quien decide qué se cobra; ya no es el único
rol que se autentica —el Colono también entra a ver lo suyo, y el Cobrador a
capturar—, pero sigue siendo el único que publica.
_Avoid_: Comité (además se presta a confusión con el `Comité de Vigilancia`, que es
otro órgano y otro rol), board. **Administración** ya no está prohibido y tampoco es
un sinónimo libre: es el nombre con el que este mismo órgano se presenta en
`/administracion` y en el acta constitutiva — ver su propia entrada, y sobre todo la
advertencia de «la administración pasada»

**Administración**:
El nombre con el que la `Mesa Directiva` se presenta en `/administracion` y con el que
la va a asentar el acta constitutiva, repartida en cuatro cargos: Administradora,
Secretaria, Tesorero y Vocal. **Es el mismo órgano**, no un segundo cuerpo — hoy el
sitio usa los dos nombres, «Mesa Directiva» en el encabezado, el panel y el código, y
«Administración» en esa página, en el menú y en el acta. Unificarlos —o dejar por
escrito por qué conviven— está pendiente (URVA-99).
_Avoid_: **La administración pasada** — es la confusión que hay que cuidar y no es un
matiz: eso es a quien `/demanda` le pide los `Comprobantes de depósito`, es anterior a
esta Mesa Directiva y no tiene nada que ver con los cuatro cargos de arriba. Al
escribir, decir cuál de las dos

**Colono**:
Propietario o residente de una Unidad en Vista Alta. En las páginas de rendición de
cuentas es el lector al que el sitio **se dirige**, y ahí no se le registra ni se le
pide identificarse: esa mitad se lee entera sin cuenta. En el control de cuotas sí es
una entidad del sistema — está en el padrón, tiene cuenta, inicia sesión y consulta
lo que se le cobra. Lo que **no** hace nunca es deber: el sujeto de cobro es la
Unidad, no la persona.
_Avoid_: Vecino, socio, miembro, usuario

**Periodo**:
El tramo de tiempo que cubre una edición de la rendición de cuentas (p. ej. los
últimos tres meses). Agrupa las Actividades y el Reporte financiero que se
presentan juntos ante una Asamblea. **Es de la rendición de cuentas y de nada más**:
no manda sobre el cobro ni se cruza con él.
_Avoid_: Trimestre (el corte no siempre es trimestral), ejercicio. **Cuota** — el mes
que cubre una Cuota **no** es un Periodo: son dos relojes distintos, uno agrupa lo
que se presenta ante la Asamblea y el otro es lo que se debe. Ese mes no se llama
Periodo en ninguna parte, y el nombre `CuotaPeriodo` que trae nvavista **no se
porta** — al portar el código hay que renombrarlo

**Propuesta**:
El planteamiento que la Mesa Directiva somete a consideración de la Asamblea:
**formalizar** el fraccionamiento como figura legal. Es un único asunto, no una lista
de obras, y los Comentarios se hacen sobre ella.
Dejó de ser el eje del sitio: el asunto ya está en trámite —el nombre de la asociación
quedó autorizado en agosto de 2026— y por dónde va se rinde en `/administracion`. Por
eso salió del menú en URVA-99. **La página no se retiró**: sigue publicada, sigue
recibiendo Comentarios, y se llega a ella por la liga que le deja «Lo que sigue» en
`/actividades`. Su texto y sus preguntas frecuentes todavía plantean a futuro lo que ya
empezó, y eso está pendiente de actualizar.
_Avoid_: Plan, iniciativa, proyecto, propuestas (en plural — aquí solo hay una)

**Actividad**:
Algo que la Mesa Directiva llevó a cabo durante el Periodo, con su fecha, publicado
como evidencia de gestión. Es una entrada que se lee en la propia página — no hay
documento adjunto que la respalde. Deliberadamente **no** lleva costo: el dinero se
rinde únicamente en el Reporte financiero, para no publicar dos cuentas del mismo
gasto.
_Avoid_: Publicación (en nvavista es otra cosa), evento, obra, tarea

**Actividades Pendientes**:
Algo que la Mesa Directiva todavía no ha hecho, publicado en «Lo que sigue» —la
segunda mitad de `/actividades`, después de la Bitácora. Deliberadamente **no**
lleva fecha comprometida: varios dependen de un tercero que lleva su propio paso,
y publicar un plazo que no se controla es prometer de más. Tampoco se marca como
cumplido: el que se cumple se convierte en Actividad y se retira (acción «Ya se
hizo» del panel). Su orden es contenido, no capricho — el primero es del que
cuelgan los demás.
_Avoid_: Tarea, compromiso (sugiere el plazo que justamente no se da), meta,
objetivo. **Lo que sigue** es el rótulo de la sección en la página; la entidad se
llama ActividadPendiente

**Convivencia**:
La sección donde la Mesa Directiva publica cómo se vive el fraccionamiento —el
manejo de la basura, el uso de las áreas comunes—. Es la única parte del sitio
que **no** rinde cuentas ni pide nada: informa. Vive en `/convivencia` y crece
con `Post`.
_Avoid_: Blog (le quita el carácter de acuerdo del fraccionamiento y sugiere
opinión), noticias, avisos, reglamento (un post puede serlo, pero la sección no
es solo eso)

**Post**:
Una publicación de `Convivencia`, con su título, su fecha, su dirección propia
(`/convivencia/manejo-de-la-basura`) y su contenido en Markdown —el único texto
del sitio que se pinta **con formato**: títulos, listas e imágenes dentro del
texto. Tiene página propia porque se comparte por enlace en el grupo de vecinos.
Deliberadamente **no** recibe Comentarios: un post se lee, no se somete a
consideración de la Asamblea. La dirección sale del `slug`, que es editable — con
el costo asumido de que un enlace ya compartido quede en 404.
_Avoid_: Publicación (en nvavista es otra cosa), artículo, entrada, nota.
**Actividad** — se parecen y no lo son: la Actividad rinde cuentas de algo ya
hecho durante el `Periodo` y se lee entera en la lista de `/actividades`; un Post
no rinde cuentas de nada y no cuelga de ningún Periodo

**Reporte financiero**:
La rendición de cuentas económica de **un mes**: un resumen de cifras que el sitio
muestra, más el enlace a la hoja de cálculo de Google donde vive el detalle y, si lo
hay, el de un PDF con lo mismo, que es más cómodo de revisar desde el celular. El
resumen existe para ser mostrado; la hoja es la fuente de verdad y no se copia aquí,
y el PDF es una copia de ella: si difieren, la que vale es la hoja.
Un mes, siempre — de ahí salen su título y su dirección, y de ahí que no se retire
nunca: cada mes rendido se queda publicado (ver `Histórico`).
_Avoid_: Balance. **Estado de cuenta** — sí existe, y es otra cosa: es lo que una
Unidad debe, se consulta por Colono con su sesión y no se presenta ante nadie; el
Reporte financiero es del fraccionamiento entero y es público sin barrera. **Corte de
caja** — también existe y es más chico todavía: la entrega de un Cobrador (ver `Corte
de caja`). **Trimestral** — el Reporte no sigue al Periodo aunque lo respalde: las
Actividades se agrupan por Periodo, el dinero se rinde mes por mes

**Histórico**:
Los meses ya rendidos, que siguen publicados con su propia dirección
(`/reporte-financiero/2026-06`). No es un archivo muerto ni una copia: es el mismo
Reporte financiero de ese mes, tal como se rindió, y nunca se corrige hacia atrás
para que cuadre con otro. `/reporte-financiero` publica siempre el mes más reciente
y los anteriores cascadean solos (`docs/adr/0005`).
_Avoid_: Archivo (sugiere que se retiró de circulación), versiones anteriores (no
son versiones de un mismo reporte, son meses distintos)

**Comprobante de depósito**:
La constancia de que un propietario depositó a la administración anterior a esta
Mesa Directiva. El sitio los **pide**, no los recibe: llegan por correo a
`comprobantes@vistaaltatx.com` —buzón propio, aparte del institucional que citan
las páginas legales— porque admiten adjuntos y en el sitio no hay ninguna pantalla
donde un Colono pueda cargar un archivo. Tampoco son una entidad del sistema — de
ellos el sitio guarda un solo dato, cuántos van, y se cuenta a mano.
_Avoid_: Pago, aportación. **Demanda** — es la ruta (`/demanda`) y nada más: en la
interfaz es una petición de comprobantes, no una acción legal, y el copy no afirma
delitos ni señala personas. **Es el término que más fácil se confunde de todo el
glosario**, porque al hablar hay tres papeles que se llaman «comprobante» y son cosas
distintas: éste es dinero que un propietario entregó a la administración **anterior**
y que este sitio ni cobró ni guarda; el `Recibo` es dinero que entra hoy y que el
sitio sí emite; y el comprobante de un gasto de la Mesa Directiva —que todavía no es
una entidad de este glosario— es dinero que sale. Al escribir, nombrar cuál de los
tres

## Participación

**Comentario**:
Pregunta o señalamiento que un visitante deja sobre la Propuesta. Nace ligado al
Teléfono validado que lo escribió y a la elección de su autor de hacerlo público o
privado.
_Avoid_: Feedback, mensaje, ticket

**Comentario público**:
El que su autor marcó para que lo lea la Asamblea. Es el único tipo que puede llegar
a aparecer en el sitio, y solo después de pasar por la Cola de moderación. En el
panel se lista junto a los privados, pero es el único que se puede publicar.
_Avoid_: Comentario abierto, visible

**Comentario privado**:
El que su autor dirigió únicamente a la Mesa Directiva. Nunca se publica: la elección
del autor es definitiva y la Mesa Directiva no puede volverlo público. Comparte lista
con los públicos en el panel, y ahí no lleva casilla de selección ni acción de
publicar — la garantía es por registro, no por estar en otra pantalla.
_Avoid_: Comentario oculto, confidencial (no es una clasificación que la Mesa
Directiva asigne — la pone el autor y lo obliga)

**Teléfono validado**:
Número celular que completó un OTP y con ello quedó habilitado para comentar.
Acredita que del otro lado hay una persona alcanzable — **no** acredita que sea
colono.
_Avoid_: Usuario, cuenta, teléfono verificado (sugiere una verificación de identidad
que no ocurre)

**Ventana de validación**:
Los 30 minutos que siguen a un OTP exitoso, durante los cuales ese teléfono puede
comentar sin volver a validarse. Al expirar no se pierde nada de lo publicado: solo
se exige un OTP nuevo para volver a escribir.
_Avoid_: Sesión (no hay sesión de usuario aquí), login temporal

**Recepción de comentarios**:
El interruptor que la Mesa Directiva controla desde el encabezado de la pantalla de
Comentarios para dejar de admitir Comentarios nuevos. Nace abierta y así se queda
hasta que alguien la cierre; cerrarla no oculta nada de lo ya publicado, solo retira
el formulario.
_Avoid_: Cierre, archivado, moderación (la Cola de moderación decide **qué se
publica**; esto decide **si se puede escribir** — son cosas distintas)

**Vía de recepción**:
Por dónde llegan los Comentarios cuando sí se admiten: escritos en el sitio con
el celular validado por SMS (`otp`), o recibidos por WhatsApp (`whatsapp`). La
mueve la Mesa Directiva desde la misma pantalla del panel, debajo de la Recepción
de comentarios, que manda sobre ella —cerrada, la vía no se usa—. La diferencia
que importa no es el canal sino **quién elige la visibilidad**: en `otp` la elige
el autor y queda fija; en `whatsapp` la captura la Mesa Directiva, y por eso el
mensaje del enlace se la pide al autor por escrito.
_Avoid_: Canal, modo, método. **Recepción de comentarios** — ése es el apagador
(¿se admiten, sí o no?), éste es el selector (¿por dónde?); confundirlos es el
error fácil

**Cola de moderación**:
El conjunto de Comentarios públicos que ya fueron escritos pero que todavía no
aparecen en el sitio. Ningún comentario público existe de cara a la Asamblea hasta
que la Mesa Directiva lo **publica**. En el panel es la pestaña de entrada de la
pantalla de Comentarios, la única que hay: ahí conviven en una sola lista los
públicos y los privados, y ahí mismo está el interruptor de Recepción de
comentarios.
_Avoid_: Pendientes, borradores (el autor ya terminó de escribir; lo que falta no es
suyo sino que se publique). **Liberar** — la acción se llama publicar, en la
interfaz y en el código (`Comentario::publicar()`)

## Padrón

**Unidad**:
El lote o la casa. **Es el sujeto de cobro: la Unidad debe, no la persona.** Quien
tiene tres lotes tiene tres adeudos que no se juntan y paga tres veces, y cuando la
Unidad cambia de dueño la deuda se queda donde está.
_Avoid_: Casa (se usa al hablar, no en el código ni en la interfaz), propiedad, lote

**Sección**:
La división del fraccionamiento a la que pertenece una Unidad. El nombre de la Unidad
es único **por Sección**, no en todo el padrón: puede haber «Casa 14» en dos
secciones. Nombrar una Unidad sin su Sección es ambiguo, así que en listas, búsquedas
y Recibos van siempre juntas.
_Avoid_: Etapa, manzana, privada (se usan al hablar; la entidad es Sección)

**Titularidad**:
El tramo de tiempo en que un Colono fue dueño de una Unidad. Cada Cuota guarda quién
era el titular al generarse, **sin mover la deuda de lugar**: sirve para saber a quién
se le cobró, no para cambiar quién debe — quien debe sigue siendo la Unidad. Por eso
hay historial y no un solo dueño actual.
_Avoid_: Propietario (es la persona, no el tramo que la liga a una Unidad), asignación

## Cobranza

**Cuota**:
Lo que una Unidad debe por un mes. Nace con monto, sobrecargo y vencimiento
**congelados**: los copia de la Vigencia de cuota que estaba al aire cuando se generó,
y corregir esa vigencia después no la recalcula, ni siquiera si sigue pendiente.
_Avoid_: Mensualidad. **Periodo** — el mes de una Cuota no es un Periodo (ver
`Periodo`), y el nombre `CuotaPeriodo` de nvavista no se porta

**Vigencia de cuota**:
Desde qué fecha aplican cierto monto, cierto sobrecargo y ciertos días de gracia. Es
una tabla con historial, no un valor que se sobrescribe: un adeudo de 2024 se cobra al
precio de 2024. El monto es **único** para todo el fraccionamiento — no hay
excepciones por Unidad.
_Avoid_: Tarifa, configuración (sugieren un valor actual que se edita; aquí cambiar de
precio es **agregar** una vigencia, no editar la anterior)

**Sobrecargo**:
Importe que se suma a una Cuota al vencer su gracia. **Se aplica una sola vez y no
crece.** Es deliberado: una deuda que crece sola llega a un número que nadie va a
pagar nunca, y entonces deja de cobrarse.
_Avoid_: Interés moratorio, recargo acumulado (justo lo que no es), multa

**Cobrador**:
Quien recibe el dinero, lo registra en el momento desde su teléfono y emite el Recibo.
Entre que cobra y entrega trae dinero del fraccionamiento en la mano; eso se salda en
el Corte de caja, y un faltante lo repone él.
_Avoid_: Gestor, recaudador

**Recibo**:
El comprobante de un pago: qué Unidad pagó, qué cubre y quién lo cobró. **Un Recibo,
una Unidad.** Toma el nombre que hasta hoy tenía el sistema visual, que por eso se
renombró a «Palette Receipt» (URVA-31) — el nombre quedó libre para lo que significa
en la calle.
_Avoid_: Pago (el Recibo es el documento, no el hecho). **Comprobante de depósito** —
eso es lo de `/demanda`, de la administración anterior, y este sitio ni lo emite ni lo
guarda (ver ahí: son tres papeles distintos)

**Corte de caja**:
La entrega del dinero de un Cobrador a la Mesa Directiva. Cierra lo que el Cobrador
trae en la mano desde el corte pasado; lo que falte es deuda suya y no toca ningún
Reporte financiero.
_Avoid_: Arqueo, depósito

## Roles

Se **acumulan**: sumarle un rol a alguien abre lo que ese rol abre y nunca le quita lo
que ya podía hacer. `Mesa Directiva`, `Cobrador` y `Colono` están definidos arriba,
donde se explica qué hace cada uno; aquí va el que no aparece en ninguna otra parte.

**Comité de Vigilancia**:
El órgano que supervisa a la `Administración`, y el rol con el que lo hace dentro del
sistema. Como órgano son tres colonos que elige la Asamblea —pares, sin coordinador ni
nadie al frente— y se publican en `/administracion`; también se le dice Comité de
Supervisión. **No es el equipo de la caseta**: los cuatro que cubren el acceso viven en
`/vigilancia`, son trabajadores y no tienen nada que ver con este órgano — las dos
páginas se llaman parecido y es la confusión fácil.

Como rol: ve todo y **no modifica nada**. Existe para poder revisar sin poder tocar —
padrón, cuotas, recibos y cortes de caja se le abren completos, y ninguna acción de
escritura. Que el rol se acumule no lo contradice: no restringe a nadie, solo abre
lectura.
_Avoid_: Auditoría, contraloría

## Constructores

**Rol**:
Lo que una cuenta (`User`) puede hacer: Admin, Constructor, Cobrador, Vigilancia,
Comité y Propietario. Se **acumulan** y se guardan con `spatie/laravel-permission`. Hoy solo Admin
abre el panel; Cobrador, Vigilancia y Comité y Propietario existen pero todavía no abren nada.

**Constructor**:
Cuenta con el rol Constructor. Se registra en `/constructores` declarándose propietario
y constructor, con nombre, apellido, celular y correo verificados —la constructora es
opcional— y entra con un código que llega al correo (guard `constructores`, sesión de
30 días). Esa sesión nunca abre el panel, aunque la cuenta también sea Admin.
_Avoid_: Contratista, colono (el Colono es el propietario del padrón, que no necesariamente construye)

**Acceso de maquinaria**:
El otro tipo de solicitud (`TipoDeAutorizacion`): de **lunes a viernes** que no sean
feriado obligatorio, de 7:00 a 13:00, y la autoriza un Admin. Dice qué maquinaria entra.

**Carta de No Adeudo**:
Documento en PDF que un Admin emite para decir que una propiedad está al corriente hasta
el fin del mes. Lleva folio (CNA012), 30 días de vigencia, **cadena original**, **sello
digital** (Ed25519) y un QR a `/validar`. No se edita; se cancela. El sitio no lleva
pagos: dice lo que declara quien la emite.

**Configuración**:
Pantalla del panel con lo que la Administración cambia sin tocar el servidor (tabla
`ajustes`). Hoy: el celular que recibe un SMS por cada solicitud de un constructor, con
un enlace de una hora que la autoriza sin entrar al panel.

**Autorización de trabajo en sábado**:
La solicitud de un Constructor para trabajar un sábado, en el horario que diga **Configuración** (7:00 a 13:00 si no se cambia), sin
herramientas mecánicas ni ruido excesivo; lo acepta con una casilla al pedirla. Nace
pendiente y la Administración la autoriza o la rechaza desde el panel, que le avisa por
correo. No se puede pedir un sábado que sea feriado obligatorio.
_Avoid_: Permiso abierto (cada solicitud es de un solo día)

**Feriado obligatorio**:
Día de descanso obligatorio (art. 74 de la Ley Federal del Trabajo) en el que el
fraccionamiento no admite ninguna actividad de obra: ni trabajadores, ni entrega de
material, ni ingreso de maquinaria. Los **feriados opcionales** no cierran la obra. Se generan por año en
**Configuración** (tabla `feriados`, reglas en `App\Support\CalendarioDeFeriados`); ahí un
opcional puede pasarse a obligatorio. Por regla del fraccionamiento también son obligatorios
Viernes Santo, Sábado Santo, Día de las Madres, 2 de noviembre, 12, 24 y 31 de diciembre.
La Administración también puede pedirla desde el panel a nombre de un Constructor ya
registrado; queda anotado quién la capturó y al Constructor le llega un correo.
