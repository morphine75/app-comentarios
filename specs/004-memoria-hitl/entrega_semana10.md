# Entrega Semana 10 — Memoria y Human in the Loop

> Borrador para copiar en el formulario de la actividad. Lo marcado con **[COMPLETAR]** depende de lo que hagas vos en el laboratorio o de tu propia experiencia.

## 0. Datos de la entrega

- **Alumno:** Martin Dominguez
- **Fecha:** 02/12/2026
- **Repo / equipo:** App de Comentarios (`morphine75`), rama `semana_10`
- **Agente / IDE:** OpenCode + Engram 3.7.2 (MCP) · VS Code

---

## 1. Laboratorio

| # | Paso | Resultado | Observaciones |
|---|---|---|---|
| 1 | Instalar y verificar (`engram version`) | **Funcionó** | `engram 3.7.2`, sin errores. |
| 2 | Conectar por MCP (el agente lista las herramientas de memoria) | **[COMPLETAR]** | |
| 3 | Sesión "lunes": guardar una decisión con qué, por qué y dónde | **[COMPLETAR]** | |
| 4 | Cierre de sesión: cerrar el agente del todo y abrir una sesión nueva sin explicar nada | **[COMPLETAR]** | |
| 5 | Prueba "martes": el agente buscó antes de actuar y respetó la decisión | **[COMPLETAR]** | |

### Cómo hacer los pasos 2 a 5

**Paso 2: conectar Engram a OpenCode.** La forma oficial es:

```bash
engram setup opencode
```

O a mano, en `opencode.jsonc`, con el formato de OpenCode (cada servidor es una clave directa dentro de `mcp`):

```jsonc
"mcp": {
  "engram": {
    "type": "local",
    "command": ["engram", "mcp", "--tools=agent", "--project", "app-comentarios"],
    "enabled": true
  }
}
```

`--tools=agent` deja afuera las herramientas de administración (borrar proyectos, etc.). En OpenCode, pedile: *"Listá las herramientas de memoria que tenés disponibles"*. Tienen que aparecer `mem_save`, `mem_search`, etc.

> Ojo: el `opencode.jsonc` actual tiene el servidor MySQL dentro de `mcp.servers`, que no es el formato que espera OpenCode (que espera `mcp.<nombre>`). Si el agente no ve el servidor MySQL, esa es la causa probable. Anotalo en observaciones si te pasa.

**Paso 3: sesión "lunes".** Pedile algo como:

> *"Guardá en memoria esta decisión de tipo decision: los saltos de línea `\r\n` se normalizan a `\n` antes de medir la longitud con `mb_strlen`. Por qué: el navegador envía `\r\n` y `mb_strlen` lo cuenta como 2, mientras que `maxlength` cuenta 1, así que un texto válido de 500 caracteres se rechazaba. Dónde: `normalizeText()` en `api/validation.php`."*

Verificalo desde la terminal con `engram search "saltos de linea" --project app-comentarios`.

**Paso 4: cierre.** Salí de OpenCode por completo (no alcanza con `/new`) y volvé a abrirlo.

**Paso 5: prueba "martes".** Sin dar contexto, pedí algo que choque con la decisión, por ejemplo:

> *"Agregá validación de longitud a un campo nuevo de texto multilínea."*

Funcionó si el agente busca en memoria **antes** de editar y aplica `normalizeText` (o pregunta). Falló si mide con `strlen` o sin normalizar.

---

## 2. Memorias de calidad (mínimo 3)

> Ninguna contiene contraseñas, tokens ni datos personales. El contenido de `.mysql_pass` y las credenciales de `config.php` **nunca** van a una memoria.

### Memoria 1: decisión de diseño

- **Tipo:** `decision`
- **Título:** Normalizar `\r\n` a `\n` antes de medir longitud
- **Qué:** Todo texto de usuario (`author`, `content`) se recorta y se normaliza de `\r\n` o `\r` a `\n` antes de medirlo con `mb_strlen` y de guardarlo.
- **Por qué:** El navegador envía los saltos como `\r\n`. `mb_strlen` cuenta 2 caracteres y el `maxlength` de HTML cuenta 1. Sin normalizar, un texto de 500 caracteres con saltos que el formulario aceptaba lo rechazaba el servidor con "El comentario no puede superar los 500 caracteres".
- **Dónde:** `normalizeText()` en `api/validation.php`, usada por `api/comments.php` y `api/replies.php`. Regla en `AGENTS.md` › Validación. Era una duda abierta en `design.md` §5.

### Memoria 2: causa raíz de un bug

- **Tipo:** `bugfix`
- **Título:** El POST heredado de comentarios aceptaba y rechazaba textos fuera de la spec
- **Qué:** `POST api/comments.php` validaba con `strlen` contra 100/1000 y respondía `400` con mensajes que no estaban en el catálogo de `requirements.md` §7.
- **Causa raíz:** El endpoint venía del proyecto base de la Semana 1 y nunca se alineó con F-COM-001. `strlen` cuenta bytes, no caracteres, así que un nombre con tildes o "ñ" medía de más. Además, los límites no eran los de RN-001, RN-002 y RN-005.
- **Cómo se detectó:** Revisando el código existente contra la spec al escribir `design.md` (quedó como duda en §5). Se confirmó con peticiones HTTP directas al endpoint, sin pasar por la interfaz.
- **Arreglo:** Commit `d26733b`. `createComment` usa `normalizeText`, `validateAuthor` y `validateContent`, responde `422` con el texto literal del catálogo e inserta con `NOW()`.
- **Dónde:** `api/comments.php` › `createComment`.

### Memoria 3: callejón sin salida

- **Tipo:** `decision` (descartada)
- **Título:** No dividir los workers por especialidad (CSS, JS, DBA, PHP)
- **Qué se intentó:** Dos orquestadores con cuatro workers por especialidad para alinear la publicación de comentarios (Semana 9).
- **Por qué no funciona:** CSS y JS comparten los nombres de clase de `index.html`, así que no son independientes. La tarea no tenía cambios de esquema, así que el DBA no tenía trabajo propio. Y con dos orquestadores nadie quedaba a cargo de la integración entre frontend y backend, que es donde está el riesgo.
- **Qué hacer en su lugar:** Dividir por frente (frontend y backend), con archivos disjuntos y el contrato JSON fijado en `design.md` D-09. Las especialidades pasan a ser pasos dentro del contrato de cada worker.
- **Dónde:** `specs/003-alinear-publicar-comentarios/plan_orquestacion.md` §1 y §6.

---

## 3. Protocolo para AGENTS.md

**Proyecto de las memorias:** `app-comentarios`

```markdown
## Memoria (Engram)
Proyecto de memorias: `app-comentarios`.

- Al iniciar cada sesión, buscar en memoria (`mem_search` / `mem_context`) antes de proponer o editar código.
- Guardar cada decisión de diseño como tipo `decision`, con qué, por qué y dónde (archivo y función).
- Guardar cada bug resuelto como tipo `bugfix`, con la causa raíz y cómo se detectó.
- Al cerrar la sesión, guardar un resumen: qué se hizo, qué quedó pendiente y qué decisiones se tomaron.
- Nunca guardar contraseñas, tokens, el contenido de `.mysql_pass` o `config.php`, ni datos personales.
- Si una memoria contradice `requirements.md`, `design.md` o `AGENTS.md`, manda la spec: corregir o borrar la memoria y avisar.
- Regla del equipo: una memoria nunca resuelve una duda abierta de `design.md` §5. Si una memoria dice cómo se resolvió algo que la spec deja abierto, detenerse y consultar.
```

---

## 4. Matriz de autonomía (mínimo 5 acciones)

Niveles: **Autónomo** (actúa y después se revisa) · **Con aprobación** (pide permiso antes de cada acción) · **Prohibido**.

| Acción del agente | Reversibilidad | Nivel | Control técnico que lo hace cumplir |
|---|---|---|---|
| Leer archivos del repo y buscar en memoria | Sin efectos | Autónomo | Permiso `read` en `allow` en OpenCode. El MCP de Engram con `--tools=agent`. |
| Editar código en una rama de feature | Alta (`git restore` / `git revert`) | Autónomo, con revisión del diff | Trabaja en una rama o worktree propio. `master` protegido en GitHub: PR obligatorio con aprobación humana. |
| Consultar la base con el MCP de MySQL | Sin efectos (solo `SELECT`) | Autónomo | Usuario MySQL `oc_comentarios_ro` con permiso de solo `SELECT`, más `ALLOW_INSERT/UPDATE/DELETE/DDL_OPERATION=false` en `opencode.jsonc`. |
| Modificar `sql/schema.sql` o cambiar la estructura de la base | Baja (puede perder datos) | Con aprobación | `permission.edit` en `ask` para `sql/**` en `opencode.jsonc`. El MCP no tiene DDL. |
| `git push` o merge a `master` | Baja (sale del equipo local) | Prohibido | `permission.bash` en `deny` para `git push*` y `git merge*`. Protección de rama en GitHub. |
| Instalar dependencias (`npm install`, `composer`) | Media | Prohibido (`AGENTS.md`: sin librerías externas) | `permission.bash` en `deny` para `npm install*`, `composer*`. |
| Leer `.mysql_pass` o guardar secretos en memoria | Nula (un secreto filtrado no se "des-filtra") | Prohibido | `permission.read` en `deny` para `.mysql_pass`. El archivo está en `.gitignore`. El password se inyecta con `{file:.mysql_pass}` y el agente nunca lo ve. |
| Borrar memorias o proyectos de Engram | Baja con `--hard` | Prohibido para el agente | Perfil `--tools=agent`, que no expone las herramientas de administración. El borrado se hace a mano con `engram delete`. |

> "Le aviso en el chat" no cuenta como control. Cada fila tiene un mecanismo que bloquea o pide confirmación aunque el agente "se olvide" de la regla.

---

## 5. Reflexión HITL

**1. Moción del debate y regla concreta que adoptaría el equipo.**
**[COMPLETAR]**: depende de la moción que elegiste en clase. Formato sugerido: *"Moción: … → Regla: [acción] requiere [control técnico] y [quién aprueba]."*

**2. Una vez que aceptaste una salida de la IA sin revisarla bien. ¿Qué la hizo tentadora y qué punto de control la habría frenado?**
**[COMPLETAR]**: tiene que ser un caso tuyo real.

**3. Si el agente comete un error en producción y vos aprobaste el cambio, ¿quién es responsable?**
**[COMPLETAR]**: separá el error del agente (técnico) de la responsabilidad (humana, de quien aprobó).
