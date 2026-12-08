# 4Ruy WealthLab — Simulador Institucional de Carteras Mixtas, Monte Carlo y Metas de Inversión

[![Version](https://img.shields.io/badge/version-9.0.2-0052ff)](https://www.4ruy.com/)
[![Zero Dependencies](https://img.shields.io/badge/dependencies-0%20(Zero%20CDN%20%7C%20Vanilla%20JS%20%2B%20PHP)-00b4d8)](#3-el-porqu%C3%A9-de-cada-decisi%C3%B3n-t%C3%A9cnica)
[![QA Audit](https://img.shields.io/badge/QA%20Determinista-100%20%2F%20100-00873e)](#9-seguridad-dise%C3%B1o-visual-y-matriz-de-auditor%C3%ADa-qa-100--100)
[![Bilingual](https://img.shields.io/badge/idiomas-ES%20%7C%20EN-052467)](#4-referencia-completa-de-par%C3%A1metros-y-controles)
[![License: MIT](https://img.shields.io/badge/License-MIT-052467.svg)](./LICENSE)

**Simulador financiero determinista + estocástico (Monte Carlo GBM multi-activo) desarrollado bajo el sistema de marca [4Ruy.com](https://www.4ruy.com/) y arquitectura de [rodrigo.us](https://rodrigo.us/).**  
Diseñado para desplegarse con **solo 2 archivos** (`index.html` + `api_market.php`), sin *build steps*, sin CDNs externos, sin bases de datos y sin exponer API keys.

> [!IMPORTANT]
> **USO EXCLUSIVAMENTE EDUCATIVO E INFORMATIVO:** 4Ruy WealthLab realiza cálculos matemáticos hipotéticos sobre parámetros históricos y supuestos del usuario. **No constituye asesoría financiera, bursátil, fiscal ni legal**, ni una recomendación de compra o venta de activos. Todo rendimiento pasado es referencial y cualquier decisión real es responsabilidad exclusiva del usuario. Consulta [la sección de Descargo Legal](#descargo-de-responsabilidad-y-limitaci%C3%B3n-de-responsabilidad) y el aviso integrado en la interfaz y en los reportes PDF.

---

## Tabla de Contenidos

- [1. Qué es 4Ruy WealthLab y qué hace](#1-qu%C3%A9-es-4ruy-wealthlab-y-qu%C3%A9-hace)
- [2. Infraestructura y Arquitectura](#2-infraestructura-y-arquitectura)
- [3. El "porqué" de cada decisión técnica](#3-el-porqu%C3%A9-de-cada-decisi%C3%B3n-t%C3%A9cnica)
- [4. Referencia Completa de Parámetros y Controles](#4-referencia-completa-de-par%C3%A1metros-y-controles)
- [5. Especificación Matemática Completa](#5-especificaci%C3%B3n-matem%C3%A1tica-completa)
- [6. Contrato de `api_market.php` y Esquema JSON](#6-contrato-de-api_marketphp-y-esquema-json)
- [7. Catálogo Base de 36 Activos y Extensibilidad](#7-cat%C3%A1logo-base-de-36-activos-y-extensibilidad)
- [8. Estructura del Repositorio, Uso Local y Despliegue](#8-estructura-del-repositorio-uso-local-y-despliegue)
- [9. Seguridad, Diseño Visual y Matriz de Auditoría QA (100 / 100)](#9-seguridad-dise%C3%B1o-visual-y-matriz-de-auditor%C3%ADa-qa-100--100)
- [10. Historial de Versiones, Reglas de Contribución, Descargo Legal y Licencia](#10-historial-de-versiones-reglas-de-contribuci%C3%B3n-descargo-legal-y-licencia)

---

## 1. Qué es 4Ruy WealthLab y qué hace

**4Ruy WealthLab** permite modelar escenarios reales de acumulación patrimonial con auditoría contable en vivo y análisis probabilístico de riesgo, sin requerir registros ni servidores complejos:

1. **Dos modos de cálculo bidireccionales:**
   - **Proyección Patrimonial (*Forward*):** dado un capital inicial ($C_0$), aporte periódico ($\text{PMT}$), frecuencia, plazo y retorno, proyecta la curva completa año a año hasta 60 años.
   - **Meta Financiera (*Goal-Seek*):** calcula analíticamente la cuota periódica exacta ($\text{PMT}$) y el monto global hoy (*lump sum*) necesarios para alcanzar una meta (ej. `$1,000,000` nominales o en dólares reales de hoy).
2. **6 frecuencias reales de aportación:** semanal (`52/año`), cada 2 semanas (`26/año`), semimensual días 1 y 15 (`24/año`), mensual (`12/año`), trimestral (`4/año`) y anual (`1/año`), con tabla comparativa interactiva al mismo presupuesto anual.
3. **Constructor de Carteras Mixtas multi-activo (%):** combina ETFs, acciones de dividendos, *Big Tech*, bonos del Tesoro, oro/plata y criptomonedas con pesos porcentuales; calcula el reparto exacto en dólares por cada aporte, las métricas ponderadas y compara **rebalanceo periódico vs. cubetas independientes sin rebalancear**.
4. **Clasificador Institucional de Riesgo (`0–100`):** asigna automáticamente un perfil (**Bajo**, **Moderado Bajo**, **Moderado**, **Moderado Alto**, **Alto Riesgo**) según riesgo base ponderado, penalizaciones por cripto/concentración y crédito por diversificación.
5. **Motor Monte Carlo Estocástico (`GBM` mensual + Correlación):** ejecuta `500`, `1,000` o `5,000` trayectorias log-normales reproducibles con corrección de Itô, usando la volatilidad histórica real ($\sigma$) calculada por `api_market.php` y la matriz de correlación $7 \times 7$ entre clases de activo (`VOL_CORR_MATRIX`). Genera gráfico de abanico (**P10 / P25 / P50 / P75 / P90**), histograma de patrimonio final (20 rangos), probabilidad de alcanzar una meta opcional y caída máxima (*Max Drawdown*) mediana.
6. **Prueba de Estrés Histórico (*Stress Testing*):** evalúa el impacto inmediato ponderado por clase de activo frente a tres crisis de mercado (*Crisis Financiera Global 2008*, *Crash COVID-19 2020* y *Mercado Bajista Tasas/Tech/Cripto 2022*).
7. **Sincronización Histórica Unificada (10 años por defecto · 1–30a) + Autocompletado Inteligente:** actualiza `CAGR` y volatilidad anualizada (`annualVol`) sobre ventana predeterminada de **10 años** (configurable de **1 a 30 años**, con **Techo prudencial 35%** opcional), buscador inteligente por **nombre de empresa o ticker** (`?suggest=` + catálogo base + índice curado de populares), chips eliminables en 1 clic e ingreso manual persistido en `localStorage`.
8. **Backtesting Histórico Real (DCA Mensual) & Benchmark S&P 500 (`VOO`):** evalúa mes a mes el comportamiento real de la cartera con aportes periódicos atravesando los ciclos `2016–2025` (COVID-2020 y Bajista 2022) frente al **S&P 500 (`VOO`)**, calcula **TWR CAGR**, caída máxima (*Max Drawdown*) y permite activar la superposición del benchmark `VOO` y su **ratio Retorno/Riesgo (Sharpe simplificado)** sobre la proyección principal.
9. **Bilingüe `ES | EN`, Enlace Compartible, Auto-Save y PDF Ejecutivo:** conmutador instantáneo (`?lang=es|en`), botón **Copiar Enlace** con serialización completa en URL, guardado automático de sesión (`wealthlab_session_v1`), comparador A/B, resumen para cliente, CSV y **reporte PDF ejecutivo** limpio (`Letter Portrait`) con gráficos `@2x` en PNG.

---

## 2. Infraestructura y Arquitectura

### 2.1 Topología Cliente–Servidor y Respaldo Público

```mermaid
flowchart LR
    U["Navegador del Usuario<br/>(Desktop / Mobile / Print PDF)"]

    subgraph HOST["Hosting Estándar PHP 7.4+ / 8.x (ej. DreamHost)"]
        HTML["index.html (Autónomo)<br/>UI Bilingüe + FinancialEngine + Backtest<br/>+ Monte Carlo + Benchmark VOO + Canvas 2D"]
        PHP["api_market.php<br/>Proxy HTTP (curl_multi paralelo)<br/>+ Suggest + Series + CAGR & annualVol (1-30a)"]
        C1["market_history_cache.json<br/>Serie mensual 32a (36 activos)<br/>TTL: 24h · schemaVersion: 2 · LOCK_EX"]
        C2["market_custom_cache.json<br/>Tickers buscados (?symbol=)<br/>Tope: 1,000 · TTL: 24h"]
        C3["market_suggest_cache.json<br/>Autocompletado (?suggest=)<br/>Tope: 500 · TTL: 12h"]
    end

    subgraph EXT["Fuentes de Mercado Públicas (Sin API Key)"]
        YF["Yahoo Finance v8 Chart & v1 Search<br/>(Acciones, ETFs, Metales & Cripto-USD<br/>period1/period2 32a, interval=1mo)"]
        FB["Kraken OHLC / Bitstamp / Binance.US<br/>(Respaldo Cripto multi-ventana)"]
    end

    U --> HTML
    HTML -- "GET ./api_market.php?years=10" --> PHP
    HTML -- "GET ./api_market.php?suggest=TEXTO" --> PHP
    HTML -- "GET ./api_market.php?symbol=TICKER&years=N" --> PHP
    HTML -- "GET ./api_market.php?series=1&ids=...&years=N" --> PHP
    PHP <--> C1
    PHP <--> C2
    PHP <--> C3
    PHP -- "1 vez cada 24h (sin CORS)" --> YF
    PHP -- "Respaldo si falla cripto" --> FB
    HTML -. "Modo estático sin PHP (cripto directo)" .-> FB
```

### 2.2 Flujo Interno del Motor Cuantitativo

```mermaid
flowchart TD
    IN["Entradas Acotadas (Clamping)<br/>C0 · PMT · Frecuencia (52/26/24/12/4/1) · Plazo<br/>Inflación · Step-Up · Impuesto · Ventana · Semilla MC"]
    MODE{"Estrategia"}

    IN --> MODE
    MODE -- "Cartera Mixta (%)" --> PM["computePortfolioMetrics()<br/>• Tasa bruta, TER y Yield ponderados<br/>• Volatilidad de cartera con VOL_CORR_MATRIX<br/>• Riesgo 0-100 y reparto $ por aporte"]
    MODE -- "Activo Individual" --> SA["Parámetros del Activo<br/>(Catálogo de 36 o Ticker Buscado/Manual)"]

    PM --> DET["Motor Determinista<br/>• simulate() periodo a periodo<br/>• closedFormFV() & solvePmt() Goal-Seek<br/>• Benchmark vs S&P 500 (VOO)"]
    SA --> DET

    PM --> MC["Monte Carlo GBM (Mulberry32)<br/>• 500 / 1,000 / 5,000 rutas mensuales<br/>• Percentiles P10..P90 + Histograma + Drawdown"]
    SA --> MC

    PM --> BT["Backtest Histórico & Stress Tests<br/>• DCA real 10a (2016-2025 / ?series=1)<br/>• Crisis 2008 / 2020 / 2022 ponderadas"]
    SA --> BT

    DET --> VER["Live Math Audit ($0.00 Diff)"]
    DET --> OUT["KPIs · Tablas · Canvas 2D · Enlace URL · CSV · PDF"]
    MC --> OUT
    BT --> OUT
```

### 2.3 Secuencia Unificada de Consulta y Caché (`?symbol=SOL&years=10`)

```mermaid
sequenceDiagram
    participant Browser as Usuario (index.html)
    participant Proxy as api_market.php (Servidor)
    participant Cache as market_custom_cache.json
    participant Market as Yahoo v8 / Kraken / Binance.US

    Browser->>Proxy: GET api_market.php?symbol=SOL&years=10
    Proxy->>Proxy: Sanitizar /^[A-Z0-9.\-\^=]{1,12}$/ + detectar $KNOWN_CRYPTOS
    Proxy->>Cache: ¿Existe SOL vigente (< 24h)?
    alt Caché vigente (< 86,400s)
        Cache-->>Proxy: Serie mensual guardada + sourceBase
        Proxy->>Proxy: Recalcular rawCagr, cappedCagr y annualVol para 10 años
        Proxy-->>Browser: JSON (cached: true, ~5ms)
    else Caché ausente o expirado
        Proxy->>Market: Paralelo Yahoo (SOL & SOL-USD) + respaldo Kraken / Binance.US
        alt < 12 puntos mensuales (IPO o token reciente)
            Proxy->>Market: Reintento 1y/1wk y 6mo/1d
            Proxy->>Proxy: isRecentIpo=true, riesgo>=82, Est. 12%
        else >= 12 puntos
            Proxy->>Proxy: Clasificar ETF/Fondo/Acción/Cripto y calcular CAGR + annualVol
        end
        Proxy->>Cache: Purgar expirados (>24h), tope 1,000 entradas, escribir con LOCK_EX
        Proxy-->>Browser: JSON (status: ok, rawCagr, cappedCagr, annualVol, source)
    end
    Browser->>Browser: Persistir en localStorage (wealthlab_custom_assets_v1)
```

---

## 3. El "porqué" de cada decisión técnica

| Decisión | Cómo está implementado | Por qué se eligió así |
| :--- | :--- | :--- |
| **Frontend en un único `index.html` sin npm/CDNs** | CSS, HTML, textos `ES/EN`, SVG/PNG en Base64, Canvas 2D y JavaScript ES6+ autocontenidos en un archivo. | Elimina fallos por CDNs caídos, pasos de compilación (*bundlers*) y bloqueos CSP en hostings compartidos; garantiza carga instantánea y portabilidad total incluso abriendo el archivo localmente. |
| **Proxy ligero en `api_market.php` sin base de datos** | `curl_multi` paralelo (con respaldo `file_get_contents`) y caché JSON en disco con `LOCK_EX` (o `sys_get_temp_dir()` si la carpeta es de solo lectura). | Resuelve el bloqueo **CORS** del navegador contra Yahoo Finance, evita exponer claves privadas en el cliente y permite leer cualquiera de las 30 ventanas (`1–30 años`) en milisegundos sin MySQL/Redis. |
| **Unificación de Stocks + Cripto (`Yahoo v8` 32a + `Kraken / Bitstamp / Binance.US`)** | `build_yahoo_monthly_url()` consulta `Yahoo v8` con ventana acotada `period1/period2` de `32` años (`interval=1mo`) y `schemaVersion: 2` para el catálogo base y búsqueda unificada; si Yahoo falla o se ejecuta en local sin PHP, cae automáticamente a **Kraken Public OHLC**, **Bitstamp** y **Binance.US**. | En acciones antiguas (`KO`, `JNJ`, `PG`), Yahoo degrada silenciosamente las peticiones sin fecha límite a velas trimestrales (`3mo`), recortando el Backtest a ~41 puntos y distorsionando el TWR CAGR. Acotar `period1/period2` a 32 años fuerza velas mensuales reales (`1mo`), mientras `schemaVersion: 2` invalida automáticamente cachés `v1` al desplegar. Además, CryptoCompare exige key (`401`) y Binance Global devuelve `451` en EE.UU. |
| **Techo prudencial `35%` + Piso `2%` (con nota de tasa real)** | `api_market.php` y `LiveMarketAPI` devuelven siempre `rawCagr` (`0–80%`) y `cappedCagr` (`2–35%`). | En horizontes de 20–30 años, componer un CAGR histórico del `50%` produce cifras astronómicas engañosas; al mismo tiempo, mostrar la tasa bruta debajo (`Real 49.4% · techo 35%` o `Real 0.0% · piso 2%`) evita que el usuario crea que la API no se actualizó y permite desactivar el tope con un clic. |
| **Auto-sincronización silenciosa solo con servidor PHP al cargar** | Al abrir la página (`DOMContentLoaded`), `triggerLiveApiSync(false, true)` consulta únicamente `api_market.php`; el respaldo directo de cripto en navegador se dispara al pulsar **Sincronizar** o cambiar de ventana (`5a/10a/20a/30a`). | Evita una condición de carrera en entornos estáticos sin PHP donde actualizar en segundo plano solo 4 criptos mezclaría datos de mercado actuales con acciones base de 2026 sin que el usuario lo pida, rompiendo la reproducibilidad inicial. |
| **Motor Monte Carlo con semilla `Mulberry32` + GBM log-normal** | Paso mensual $\Delta t = 1/12$, deriva ajustada por Itô ($\mu - \tfrac{1}{2}\sigma^2$) y generador pseudoaleatorio de 32 bits `Mulberry32` + Box-Muller exacto. | Un simulador puramente aleatorio impediría auditar regresiones. Con semilla determinista por defecto (`42026`) se comprueba contra un oráculo en Python al centavo, se demuestra que $\sigma \to 0$ converge exactamente al cálculo determinista, y el usuario puede generar nuevas trayectorias con **↻ Nueva Semilla**. |
| **Matriz de correlación $7 \times 7$ entre clases de activo** | `VOL_CORR_MATRIX` calcula $\sigma_p = \sqrt{w^T \Sigma w}$ en lugar de un promedio ponderado lineal de volatilidades. | Refleja el beneficio real de diversificar (ej. bonos `SGOV`/`BND`, oro `GLD`, dividendos y cripto); de lo contrario, añadir bonos no reduciría correctamente la dispersión en Monte Carlo. |
| **Ventana histórica predeterminada de `10 años`** | `inputHistoryYears` (`value="10"`), pill `10a` activo, `CACHE_KEY: 'wealthlab_live_cagr_v3'` y `$requestedYears` default `10` en PHP. | Una ventana de 5 años queda sesgada por un único ciclo alcista post-COVID; **10 años** captura un ciclo completo (expansión, COVID-2020, bajista 2022 y recuperación), generando `CAGR` y `annualVol` mucho más realistas para proyección y Monte Carlo (activos más jóvenes siguen usando `Xa máx.`). |
| **Autocompletado híbrido (`?suggest=` + índice local)** | Combina coincidencias en `ASSET_PRESETS`, búsqueda en vivo vía `api_market.php?suggest=` (Yahoo Finance Search v1 con caché 12h) e índice curado `POPULAR_SEARCH_INDEX` (49 símbolos adicionales curados; 85 indexados localmente junto al catálogo base). | Evita que el usuario tenga que memorizar símbolos bursátiles: puede escribir `"Coca"`, `"Mercado Libre"`, `"Nubank"` o `"Cardano"` tanto con PHP activo como en modo estático local, y eliminar sus tickers añadidos con el botón `×`. |
| **Enlace compartible + Auto-Save con guardia `isHydratingState`** | `buildShareUrl()` / `applyStateFromUrl()` serializan toda la simulación en parámetros URL; `wealthlab_session_v1` guarda automáticamente la última sesión tras finalizar el primer render. | Permite compartir carteras exactas con un clic sin base de datos y recordar el último trabajo al recargar, mientras `isHydratingState` garantiza que cargar la página limpia no contamine el almacenamiento antes de que el usuario interactúe y `#btnResetDefaults` limpie todo al estado base. |
| **Benchmark vs. S&P 500 (`VOO`) & Backtest DCA mensual** | Toggle `#chkBenchmarkSp500` superpone `VOO` y calcula Alpha/Sharpe; `#historicalBacktestSection` simula DCA mes a mes sobre 120 meses (`2016–2025` o series reales `?series=1`, deduplicando cierres por mes `YYYY-MM` y exigiendo continuidad mensual estricta `dMonths === 1`). | Responde directamente si el riesgo extra de una cartera supera o no a invertir pasivamente en el S&P 500, tanto en proyección matemática como atravesando caídas históricas reales sin contaminación por velas trimestrales ni huecos. |
| **Instantáneas `@2x` en PNG para PDF (`#printChartImg`, `#printMcFanImg`, `#printMcHistImg`, `#printBacktestImg`)** | Al renderizar o imprimir (`beforeprint`), los Canvas 2D se exportan a `<img class="print-only-chart">` de doble densidad y en `@media print` se ocultan barras laterales, inputs y desplegables. | Los navegadores frecuentemente escalan o recortan `<canvas>` interactivos al generar PDF. Renderizar imágenes `@2x` dedicadas en hoja `Letter Portrait` produce reportes ejecutivos nítidos aptos para entregar a un cliente. |
| **Logos embebidos en Base64 dentro de `index.html`** | Los 3 activos visuales de **4Ruy** y **rodrigo.us** se almacenan como `data:image/png;base64` y `data:image/jpeg;base64` dentro del propio HTML. | Garantiza portabilidad total en un único `index.html` sin rutas rotas ni carpetas `assets/` obligatorias en el repositorio público o al abrirlo localmente. |

---

## 4. Referencia Completa de Parámetros y Controles

### 4.1 Parámetros de Entrada del Usuario (UI y Estado)

| Parámetro (Control UI / Campo `state`) | Rango Acotado (`clampNum`) | Valor por Defecto | Qué controla y por qué tiene ese límite |
| :--- | :--- | :--- | :--- |
| **Idioma** (`#btnLangEs` / `#btnLangEn` / `?lang=`) | `'es'` \| `'en'` | `'es'` (o URL / `localStorage`) | Traduce interfaz, catálogo, diagnósticos, gráficos Canvas 2D, resumen copiado, CSV y PDF. |
| **Nombre de Cliente** (`inputClientName`) | Texto saneado (`escapeHtml`) | `'Inversor Privado'` / `'Private Investor'` | Personaliza el diagnóstico en pantalla, PDF y propuesta copiada sin riesgo de XSS. |
| **Modo de Cálculo** (`tabModeForward` / `tabModeGoal`) | `'forward'` \| `'goal'` | `'forward'` | Alterna entre proyectar patrimonio futuro o resolver la cuota periódica necesaria (*Goal-Seek*). |
| **Estrategia** (`tabStrategyPortfolio` / `tabStrategySingle`) | `'portfolio'` \| `'single'` | `'portfolio'` | Simula cartera mixta rebalanceada (%) o un activo individual. |
| **Frecuencia de Aporte** (`selectFrequency`) | `52, 26, 24, 12, 4, 1` | `'weekly'` (`52/año`) | Modela flujos reales (viernes semanales, catorcenal, días 1 y 15, mensual, trimestral o anual). |
| **Capital Inicial ($C_0$)** (`inputC0`) | `$0` – `$1,000,000,000` | `$0` | Capital invertido al día 0 (`t = 0`). Evita entradas negativas o `NaN`. |
| **Aporte por Periodo ($\text{PMT}$)** (`inputPmt`) | `$0` – `$10,000,000` | `$100` | Monto aportado en cada periodo según la frecuencia seleccionada (en modo *Forward*). |
| **Meta Financiera Objetivo** (`inputTarget`) | `$0` – `$10,000,000,000` | `$1,000,000` | Patrimonio objetivo a alcanzar (nominal o en dólares de hoy según vista activa) en modo *Goal-Seek*. |
| **Horizonte en Años ($T$)** (`inputYears`) | `1` – `60` (entero) | `10` | Duración total del plan; acotado a 60 años para evitar desbordamientos exponenciales irreales. |
| **Tasa Anual Bruta ($r$)** (`inputRate`) | `0%` – `60%` | `13.66%` (cartera base) | Retorno bruto esperado antes de comisiones (`TER`). En cartera mixta se calcula como $\sum w_k r_k$; si se edita manualmente, se propaga con etiqueta `(manual)` al desglose de cartera y Radar Multi-Activo. |
| **Comisión / Expense Ratio (`TER`)** (`inputTer`) | `0%` – `10%` | `0.016%` (cartera base) | Comisión anual neta descontada de la tasa bruta ($r_{\text{net}} = r - \text{TER}$). Escenarios con tasa neta negativa ($r < \text{TER}$) componen y se formatean limpiamente (`fmtSignedUSD` / `fmtSignedCompactUSD`) sin `+-` ni `$-`. |
| **Inflación Anual Estimada** (`inputInflation`) | `0%` – `30%` | `3.0%` | Deflacta el patrimonio futuro para estimar poder adquisitivo real en dólares de hoy. |
| **Incremento Anual del Aporte (`Step-Up`)** (`inputStepUp`) | `0%` – `30%` | `0.0%` | Incremento anual compuesto sobre el aporte periódico (ej. acompañar subidas salariales). |
| **Impuesto sobre Ganancia** (`inputTaxRate`) | `0%` – `60%` | `0.0%` | Estima la retención fiscal sobre la plusvalía acumulada al rescate final. |
| **Banda Escenarios (± Spread)** (`inputSpread`) | `0.5%` – `30%` | `5.3%` (cartera base) | Define los escenarios Conservador ($r - \text{spread}$) y Optimista ($r + \text{spread}$). |
| **Convención / Momento / Vista** (`selectMethod`, `selectTiming`, `selectRealToggle`) | `'nominal'\|'effective'`, `'end'\|'begin'`, `'nominal'\|'real'` | `'nominal'`, `'end'`, `'nominal'` | Controla división `R/P` vs. tasa efectiva equivalente $(1+r)^{1/P}-1$, anualidad ordinaria o anticipada y vista nominal vs. real. |
| **Ventana Histórica API** (`inputHistoryYears`) | `1` – `30` (entero) | `10` | Ventana de años usada por `api_market.php`, `LiveMarketAPI` y Backtest para CAGR, volatilidad (`annualVol`) y series reales. |
| **Buscador / Autocompletado** (`inputLookupTicker`) | `2` – `48` caracteres | Vacío | Acepta nombre de empresa o ticker; despliega hasta 8 sugerencias con teclado (`↑/↓/Enter/Esc`) y genera chips eliminables (`customTickersChips`). |
| **Benchmark S&P 500 (`VOO`)** (`chkBenchmarkSp500`) | `true` \| `false` | `false` | Superpone la curva `S&P 500 (VOO)` en el gráfico principal y muestra barra de comparación (`Alpha` y Sharpe simplificado). |
| **Techo Prudencial 35%** (`chkCapCryptoCagr`) | `true` \| `false` | `true` | Limita tasas históricas extremas al rango prudencial `[2%, 35%]` sin perder la referencia `rawCagr`. |
| **Simulaciones Monte Carlo** (`selectMcTrials`) | `500` \| `1000` \| `5000` (clamp `100..5000`) | `1000` | Número de trayectorias GBM; `1,000` ofrece equilibrio entre estabilidad estadística y respuesta en ~15 ms. |
| **Meta Opcional Monte Carlo** (`inputMcGoal`) | `$0` – `$10,000,000,000` o vacío | `null` (usa Capital Aportado) | Permite consultar probabilidad de superar una cifra concreta en modo *Forward*; en modo *Goal* refleja `targetFv`. |
| **Semilla PRNG Monte Carlo** (`btnMcReseed` / `state.mcSeed`) | Entero `uint32` | `42026` | Garantiza reproducibilidad en auditoría y permite explorar nuevas secuencias aleatorias bajo demanda. |

### 4.2 Persistencia en Navegador (`localStorage`) y Parámetros URL

- **Parámetros URL compartibles (`Copiar Enlace` / `buildShareUrl()`):**
  - `?lang=es|en` (idioma), `m=forward|goal` (modo), `s=portfolio|single` (estrategia), `p=id:peso,...` (composición de cartera, ej. `p=sp500:60,btc:40`), `a=ASSET_ID` (activo individual), `f=weekly|biweekly|semimonthly|monthly|quarterly|annual`, `c0`, `pmt`, `t` (meta), `y` (años), `r`, `ter`, `inf`, `su`, `tax`, `sp`, `v=nominal|real`, `meth=nominal|effective`, `tim=end|begin`, `bm=1` (benchmark VOO), `hy` (histórico `1–30`), `cap=1|0`, `mt` (trials MC), `ms` (semilla MC), `mg` (meta MC) y `cn` (cliente saneado).
  - La URL tiene prioridad sobre la sesión guardada en `localStorage`; pulsar **Restablecer** limpia los parámetros y devuelve los valores base.
- `wealthlab_lang_v1`: guarda la preferencia de idioma (`'es'` o `'en'`).
- `wealthlab_session_v1`: autoguarda la última configuración completa del usuario tras cada edición (`isHydratingState` evita sobreescrituras al arrancar limpio).
- `wealthlab_live_cagr_v3`: caché local de métricas descargadas (`10a` por defecto) con metadato `_meta.historyYears` y expiración de 24 horas.
- `wealthlab_custom_assets_v1`: conserva los tickers buscados o añadidos manualmente (eliminables uno a uno con `×` desde `#customTickersChips`).

### 4.3 Carteras Preconfiguradas y 7 Casos Rápidos

**4 carteras preconfiguradas (`PORTFOLIO_PRESETS`):**

| Clave | Perfil | Composición Ponderada |
| :--- | :--- | :--- |
| `user_mix` | **Cartera Base** | `30% BTC` · `20% SCHD` · `20% KO` · `20% SWPPX` · `10% GOOGL` |
| `defensive` | **Defensiva / Dividendos** | `35% SCHD` · `25% KO` · `20% PEP` · `20% SWPPX` |
| `conservative` | **Conservadora** | `50% AOR (60/40)` · `25% GLD` · `25% JNJ` |
| `aggressive` | **Agresiva / Growth & Cripto** | `35% BTC` · `20% SOL` · `25% NVDA` · `20% QQQ` |

**7 casos rápidos interactivos (`applyQuickCase`):**

| ID de Caso | Modo | Estrategia / Activo o Cartera | Frecuencia | Aporte / Meta | Plazo |
| :--- | :--- | :--- | :--- | :--- | :---: |
| `mixed_user_100wk` | Forward | Cartera `user_mix` | Semanal (`52/año`) | `$100/sem` | `10a` |
| `mixed_defensive` | Forward | Cartera `defensive` | Semanal (`52/año`) | `$100/sem` | `15a` |
| `mixed_aggressive` | Forward | Cartera `aggressive` | Semanal (`52/año`) | `$100/sem` | `10a` |
| `sp500_300` | Forward | Individual `VOO` (`sp500`) | Mensual (`12/año`) | `$300/mes` | `10a` |
| `goal_1m_10y` | Goal-Seek | Individual `VOO` (`sp500`) | Mensual (`12/año`) | Meta `$1,000,000` | `10a` |
| `weekly_friday_75` | Forward | Individual `VOO` (`sp500`) | Semanal (`52/año`) | `$75/sem` | `10a` |
| `biweekly_150` | Forward | Individual `VOO` (`sp500`) | Catorcenal (`26/año`) | `$150/2sem` | `10a` |

---

## 5. Especificación Matemática Completa

### 5.1 Motor Determinista (*Forward* y *Goal-Seek*)

- **Tasa neta anual:** $r_{\text{net}} = \frac{r_{\text{bruto}} - \text{TER}}{100}$.
- **Tasa por periodo ($i_p$)** para $P \in \{52, 26, 24, 12, 4, 1\}$ periodos al año:
  - **Nominal (`nominal`):** $i_p = \frac{r_{\text{net}}}{P}$
  - **Efectiva Equivalente (`effective`):** $i_p = (1 + r_{\text{net}})^{1/P} - 1$
- **Valor Futuro Exacto en Forma Cerrada (`closedFormFV`):** sea $\tau = (1 + i_p)$ si el aporte es al inicio (`begin`) o $\tau = 1$ si es al fin (`end`), $r_{\text{eff}} = (1 + i_p)^P - 1$ y $g = \text{stepUp}/100$:
  $$\text{FV}_{\text{unidad,1a}} = \frac{(1 + i_p)^P - 1}{i_p}\cdot\tau, \qquad \text{FV} = C_0(1+i_p)^{PT} + \text{PMT}\cdot\text{FV}_{\text{unidad,1a}}\cdot\frac{(1+r_{\text{eff}})^T - (1+g)^T}{r_{\text{eff}} - g}$$
  *(con la forma límite $T(1+r_{\text{eff}})^{T-1}$ cuando $r_{\text{eff}} \approx g$, e inverso analítico directo en `solvePmt()`).*
- **Conciliación contable en vivo (`renderLiveMathAudit`):** la simulación periodo a periodo (`simulate()`) se compara en cada render contra `closedFormFV()`, exigiendo diferencia `< $0.01` (en el caso base `$0.00`, error de punto flotante $\sim 10^{-10}$).
- **Poder adquisitivo y retiro seguro:** $\text{Real}_t = \frac{\text{Nominal}_t}{(1 + \pi)^t}$ y renta pasiva mensual **4% SWR** $= \frac{\text{Patrimonio} \times 0.04}{12}$.

### 5.2 Cartera Mixta, Riesgo y Caso Base Auditado

Para pesos normalizados $w_k$ ($\sum w_k = 1$):
$$R_p = \sum w_k R_k, \qquad \text{TER}_p = \sum w_k \text{TER}_k, \qquad Y_p = \sum w_k Y_k$$

**Vector base auditado (`$100/semana`, 52/año, `C0 = $0`, inflación `3%`):**
- **Asignación:** `30% BTC` (`$30/sem`) · `20% SCHD` (`$20/sem`) · `20% KO` (`$20/sem`) · `20% SWPPX` (`$20/sem`) · `10% GOOGL` (`$10/sem`).
- **Métricas:** Bruto `13.66%` · TER `0.016%` · **Neto `13.644%`** · Dividend Yield `1.44%` · Banda `±5.3%` · Riesgo **`65.6 / 100` (*Moderado Alto*)** · Volatilidad ponderada correlacionada **`25.5%`** (vs. `31.6%` suma simple).
- **Resultados con rebalanceo periódico (conciliación `$0.00`):**
  - 5 años (`$26,000.00` aportados): **`$37,214.77`**
  - 10 años (`$52,000.00` aportados): **`$110,768.23`** *(sin rebalancear en cubetas independientes: **`$119,737.95`**)*
  - 20 años (`$104,000.00` aportados): **`$543,471.90`**
  - 30 años (`$156,000.00` aportados): **`$2,233,780.27`**

**Reglas del Clasificador de Riesgo (`0–100`):**
1. Base ponderada: $\sum w_k \cdot \text{riskScore}_k$ (`63.6` en caso base).
2. Penalizaciones: `+5` si cripto $\ge 20\%$ (`+10` si $\ge 40\%$); `+4` si una sola acción no-ETF $\ge 40\%$.
3. Crédito de diversificación: `-3` si hay $\ge 4$ activos, peso máximo individual $\le 35\%$ y ETFs/Fondos $\ge 30\%$.
4. Umbrales: `0–34` Bajo · `35–49` Mod. Bajo · `50–62` Moderado · `63–74` Mod. Alto · `75–100` Alto Riesgo.

### 5.3 Volatilidad de Cartera (`VOL_CORR_MATRIX`) y Monte Carlo (`GBM`)

**Volatilidad de cartera con matriz de correlación por clase:**
$$\sigma_p = \sqrt{\sum_{i}\sum_{j} w_i w_j \sigma_i \sigma_j \rho_{b(i), b(j)}}, \qquad \rho_{ii} = 1.0$$

| Clase ($b$) | `bonds` | `etf_mixed` | `etf_index` | `dividend_stock` | `growth_stock` | `commodity` | `crypto` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **`bonds` (`BND`, `SGOV`)** | `0.70` | `0.45` | `0.12` | `0.10` | `0.08` | `0.15` | `0.05` |
| **`etf_mixed` (`AOR`)** | `0.45` | `0.88` | `0.85` | `0.72` | `0.70` | `0.15` | `0.25` |
| **`etf_index`** | `0.12` | `0.85` | `0.85` | `0.72` | `0.78` | `0.08` | `0.35` |
| **`dividend_stock`** | `0.10` | `0.72` | `0.72` | `0.55` | `0.52` | `0.08` | `0.22` |
| **`growth_stock`** | `0.08` | `0.70` | `0.78` | `0.52` | `0.62` | `0.05` | `0.42` |
| **`commodity`** | `0.15` | `0.15` | `0.08` | `0.08` | `0.05` | `0.72` | `0.18` |
| **`crypto`** | `0.05` | `0.25` | `0.35` | `0.22` | `0.42` | `0.18` | `0.80` |

**Dinámica estocástica mensual (`runMonteCarlo`, $\Delta t = 1/12$):**
$$r_{\text{m,base}} = (1 + i_p)^{P/12} - 1, \qquad \mu_{\text{paso}} = \ln(1 + r_{\text{m,base}}), \qquad r_t = \exp\!\left(\left(\mu_{\text{paso}} - \tfrac{1}{2}\sigma_p^2\Delta t\right) + \sigma_p\sqrt{\Delta t}\,Z_t\right) - 1$$
- $Z_t \sim \mathcal{N}(0,1)$ se genera con `Mulberry32` + transformada **Box-Muller con reserva en caché**, permitiendo paridad exacta entre JavaScript y Python.
- En cada paso se calcula la caída pico-a-valle (*Drawdown*) y al finalizar las $N$ simulaciones se extraen percentiles lineales interpolados (**P10, P25, P50, P75, P90**), la probabilidad de superar meta/capital y un **histograma de 20 rangos** entre `P02` y `P98`.
- **Resultados Monte Carlo verificados en caso base (10 años, `1,000` sims, semilla `42026`, $\sigma_p = 25.5\%$):** **P10 `$51,451.98`** · **Mediana P50 `$94,520.86`** *(arrastre de volatilidad frente a `$110,768.23` lineal)* · **P90 `$192,780.31`** · **Probabilidad de superar capital `89.5%`** · **Caída máxima mediana `-28.5%`**.
- **Nota de convergencia temporal ($\sigma = 0$):** dado que `runMonteCarlo` avanza en pasos mensuales ($\Delta t = 1/12$), con flujo semanal (`52/año`) y $\sigma = 0$ produce **`$110,284.96`** frente a **`$110,768.23`** del motor lineal semanal (`-0.44%` por *timing* de flujo intra-mensual), mientras que con frecuencia mensual (`periodsPerYear = 12`) converge con diferencia `< $0.01`.

### 5.4 Matriz de Choques en Pruebas de Estrés Histórico (`computeStressTests`)

| Escenario Histórico | `bonds` | `etf_mixed` | `etf_index` | `dividend_stock` | `growth_stock` | `commodity` | `crypto` | Excepciones calibradas / Caso base |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **Crisis Financiera Global 2008** (`Oct 2007 – Mar 2009 · ~36m`) | `-2.0%` | `-31.0%` | `-50.0%` | `-44.0%` | `-54.0%` | `-12.0%` | `-75.0%` | Cartera base: **`-56.7%`** |
| **Crash COVID-19 2020** (`Feb – Mar 2020 · ~5m`) | `-1.5%` | `-20.0%` | `-33.0%` | `-30.0%` | `-30.0%` | `-10.0%` | `-50.0%` | Cartera base: **`-37.2%`** |
| **Bajista Tasas / Tech / Cripto 2022** (`Ene – Dic 2022 · ~18m`) | `-13.0%` | `-16.0%` | `-22.0%` | `-12.0%` | `-38.0%` | `-6.0%` | `-65.0%` | `SGOV: -0.5%`, `QQQ: -32.5%` · Cartera base: **`-34.5%`** |

### 5.5 Benchmark vs. S&P 500 (`VOO`) y Ratio Retorno/Riesgo (`computeBenchmarkComparison`)

Al invertir exactamente la misma cuota periódica $\text{PMT}$ y capital inicial $C_0$ en el S&P 500 (`VOO`, tasa `10.2%`, TER `0.03%`, $\sigma_{\text{VOO}} = 16.5\%$):
$$\text{Alpha}_{\text{nom}} = \text{FV}_{\text{cartera}} - \text{FV}_{\text{VOO}}, \qquad \text{Sharpe}_{\text{simpl.}} = \frac{r_{\text{net}} - r_f}{\sigma}, \qquad r_f = 4.2\%\text{ (T-Bill / SGOV)}$$
- **Resultados verificados en caso base (10 años, `$100/sem`):** Cartera **`$110,768.23`** vs. S&P 500 **`$90,099.73`** · **Alpha `+$20,668.49` (`+22.9%`)** · **Sharpe simplificado `0.37` vs. `0.36`**. En vista real ajustada por inflación (`viewMode = 'real'`, `3%` anual): Cartera real **`$82,421.96`** vs. S&P 500 real **`$67,042.66`** · **Alpha real `+$15,379.30`**.

### 5.6 Backtesting Histórico Real — DCA Mensual (`runHistoricalBacktest`)

Evalúa mes a mes durante los últimos $\min(10, T)$ años (`2016-01` a `2025-12`, `120` meses por defecto) con flujo equivalente mensual $\text{PMT}_{\text{mes}} = \frac{\text{PMT}\cdot P}{12}(1+g)^{\lfloor t/12 \rfloor}$ y descuento de comisión mensual $\text{TER}/12$:
$$r_{\text{net}, t} = \max\!\left(-0.99,\; \sum_{k} w_k\, r_{k, t} - \frac{\text{TER}_p}{12}\right), \qquad \text{TWR CAGR} = \left(\prod_{t=1}^{M}(1+r_{\text{net}, t})\right)^{12/M} - 1$$
- En modo estático utiliza la matriz calibrada `HISTORICAL_CLASS_RETURNS` (`120` meses reflejando 2016–2019, COVID-2020 y Bajista 2022); al sincronizar con `api_market.php`, actualiza el backtest mediante `?series=1` usando cierres mensuales reales alineados de Yahoo/Kraken con deduplicación estricta por mes `YYYY-MM` (`toMonthReturnMap`) y guardia de continuidad mensual estricta (`dMonths === 1` + tramo contiguo final), rechazando cualquier serie trimestral o discontinua para proteger el TWR CAGR.
- **Resultados verificados en caso base (10 años `2016-01 → 2025-12`, `$52,000` aportados):** Patrimonio realizado **`$299,176.35`** (`$222,615.30` reales) vs. S&P 500 **`$115,768.54`** · **TWR CAGR `36.62%`** · **Caída Máx. `-34.5%`** (mejor mes `+21.5%` / peor mes `-16.6%`).

---

## 6. Contrato de `api_market.php` y Esquema JSON

### Endpoints disponibles

1. **Modo 1 — Catálogo base (36 activos):**
   - `GET api_market.php` → ventana predeterminada de `10` años (desde caché de 24h `schemaVersion: 2` obtenida con `period1/period2` a `32` años e `interval=1mo`, incluyendo `sourceBase` por activo).
   - `GET api_market.php?years=20` → recalcula CAGR y `annualVol` al vuelo sobre `20` años para los 36 activos usando la serie mensual completa cacheada (`1` a `30` años).
   - `GET api_market.php?years=30&force=1` → fuerza descarga en paralelo desde Yahoo (`period1/period2` 32a, `1mo`) / Kraken / Binance.US (con *cooldown* anti-abuso de `60 s`).

2. **Modo 2 — Búsqueda dinámica unificada (`Stocks + ETFs + IPOs + Cripto`):**
   - `GET api_market.php?symbol=PLTR&years=10`
   - `GET api_market.php?symbol=SOL&years=10`
   - Validación estricta: `/^[A-Z0-9.\-\^=]{1,12}$/`. Si coincide con `$KNOWN_CRYPTOS` (40 criptos principales) o sufijos `-USD`/`USDT`, consulta ambos en paralelo (`$symbol` y `$symbol-USD`) y activa respaldo Kraken (`interval=21600`) / Binance.US (`1M`, límite `360`). Si tiene `< 12` puntos mensuales, reintenta `1y/1wk` y `6mo/1d`; si sigue siendo un IPO muy reciente, devuelve `isRecentIpo: true` con estimado `12%` editable.

3. **Modo 3 — Autocompletado inteligente por nombre o ticker:**
   - `GET api_market.php?suggest=mercado%20libre`
   - Valida longitud de consulta (`2` a `40` caracteres), consulta `query2.finance.yahoo.com/v1/finance/search`, filtra tipos permitidos (`EQUITY`, `ETF`, `MUTUALFUND`, `CRYPTOCURRENCY`, `INDEX`), cachea hasta `500` consultas por `12 h` en `market_suggest_cache.json` (`LOCK_EX`) y devuelve hasta `8` coincidencias con `symbol`, `name`, `quoteType`, `assetClass` y `exchange`.

4. **Modo 4 — Series mensuales alineadas para Backtesting Real:**
   - `GET api_market.php?series=1&ids=btc,schd,ko,swppx,googl&years=10`
   - Devuelve los pares `[timestamp, close]` deduplicados por clave mensual `YYYY-MM` (`gmdate('Y-m', $ts)` en `extract_yahoo_series()` y `extract_kraken_series()`, conservando el cierre más reciente de cada mes) y recortados a la ventana solicitada (manteniendo un margen de 2 puntos previos al corte para evitar desfases de día entre fondos mutuos y acciones en el primer mes) tanto para los 36 activos base como para tickers personalizados en caché, incluyendo siempre `sp500` (`VOO`) como referencia.

### Cálculos de retorno y volatilidad en servidor
- **CAGR real (`rawCagr`):** acotado a `[0.0%, 80.0%]` y redondeado a 2 decimales.
- **CAGR prudencial (`cappedCagr`):** `min(35.0, max(2.0, $cagr))`. Si la historia disponible es menor a `requestedYears - 0.6`, marca `isMaxAvailable: true` con etiqueta `Xa máx.`.
- **Volatilidad histórica anualizada (`annualVol`):** sobre los retornos logarítmicos consecutivos $r_i = \ln(P_i / P_{i-1})$ dentro de la ventana activa (si hay $\ge 6$ intervalos con $\Delta t_i > 0.01$ años):
  $$\sigma = \sqrt{\frac{\text{Var}(r_i)}{\overline{\Delta t}}} \times 100, \qquad \text{acotado a } [1.0\%, 120.0\%]$$

### Ejemplo de respuesta JSON — Modo 1 (`GET api_market.php?years=10`)

```json
{
  "status": "ok",
  "cached": true,
  "cacheAgeSeconds": 42,
  "requestedYears": 10,
  "updatedAt": "2026-12-06T00:00:00+00:00",
  "updatedTs": 1796515200,
  "ttlSeconds": 86400,
  "liveCount": 36,
  "total": 36,
  "assets": {
    "btc": {
      "symbol": "BTC-USD",
      "rawCagr": 47.02,
      "cappedCagr": 35,
      "annualVol": 66.84,
      "lastPrice": 45636.3,
      "yearsSpan": 10.01,
      "requestedYears": 10,
      "isMaxAvailable": false,
      "sourceBase": "Yahoo",
      "source": "Yahoo (10a)",
      "updatedAt": "2026-12-06T00:00:00+00:00"
    }
  }
}
```

### Ejemplo de respuesta JSON — Modo 2 (`?symbol=BTC&years=10`)

```json
{
  "status": "ok",
  "symbol": "BTC",
  "name": "Bitcoin USD",
  "instrumentType": "CRYPTOCURRENCY",
  "category": "Cripto / Buscada",
  "assetClass": "crypto",
  "riskScore": 94,
  "spread": 14,
  "rawCagr": 47.02,
  "cappedCagr": 35,
  "annualVol": 66.84,
  "lastPrice": 45636.3,
  "yearsSpan": 10.01,
  "requestedYears": 10,
  "isMaxAvailable": false,
  "isRecentIpo": false,
  "sourceBase": "Yahoo",
  "source": "Yahoo (10a)",
  "updatedAt": "2026-12-06T00:00:00+00:00",
  "cached": false
}
```

### Ejemplo de respuesta JSON — Modo 3 (`?suggest=coca`)

```json
{
  "status": "ok",
  "query": "coca",
  "cached": false,
  "results": [
    {
      "symbol": "KO",
      "name": "Coca-Cola Company (The)",
      "quoteType": "EQUITY",
      "assetClass": "growth_stock",
      "exchange": "NYSE"
    }
  ]
}
```

### Ejemplo de respuesta JSON — Modo 4 (`?series=1&ids=btc,sp500&years=10`)

```json
{
  "status": "ok",
  "requestedYears": 10,
  "updatedAt": "2026-12-08T18:00:00+00:00",
  "series": {
    "btc": [[1451606400, 368.77], [1454284800, 437.70]],
    "sp500": [[1451606400, 177.96], [1454284800, 178.10]]
  },
  "sources": { "btc": "Yahoo", "sp500": "Yahoo" }
}
```

### Códigos HTTP, estados y verificación rápida con `curl`

| HTTP | `"status"` | Cuándo ocurre |
| :---: | :--- | :--- |
| `200` | `"ok"` | Catálogo (Modo 1 con `liveCount > 0`), ticker (Modo 2), sugerencias (Modo 3) o series (Modo 4). |
| `200` | `"degraded"` | Modo 1/4 sin series externas válidas disponibles; el cliente mantiene los valores base 2026. |
| `400` | `"error"` | Símbolo inválido en `?symbol=` o consulta `?suggest=` menor a 2 / mayor a 40 caracteres. |
| `404` | `"not_found"` | No se encontraron datos suficientes en Yahoo, Kraken ni Binance.US para el símbolo solicitado. |

```bash
# 1. Verificar catálogo base (10 años por defecto)
curl -s "https://tudominio.com/simulador/api_market.php?years=10" | head -c 400

# 2. Verificar autocompletado inteligente por nombre
curl -s "https://tudominio.com/simulador/api_market.php?suggest=coca"

# 3. Verificar búsqueda dinámica de un ticker/cripto
curl -s "https://tudominio.com/simulador/api_market.php?symbol=SOL&years=10"

# 4. Verificar rechazo HTTP 400 ante símbolo inválido
curl -i "https://tudominio.com/simulador/api_market.php?symbol=INVALID!!!"
```

---

## 7. Catálogo Base de 36 Activos y Extensibilidad

Cada activo mantiene **paridad exacta 1 a 1** en `ASSET_PRESETS` (`index.html`), `<select id="selectAssetCatalog">` (`index.html`) y `$CATALOG` (`api_market.php`):

| Grupo | Cantidad | Activos incluidos (`ID` / Ticker) |
| :--- | :---: | :--- |
| **1. Índices, ETFs y Renta Fija** | `12` | `sp500` ([VOO](https://investor.vanguard.com/investment-products/etfs/profile/voo)), `swppx` ([SWPPX](https://www.schwabassetmanagement.com/products/swppx)), `vti` (`VTI`), `qqq` ([QQQ](https://www.invesco.com/qqq-etf/en/home.html)), `schd` ([SCHD](https://www.schwabassetmanagement.com/products/schd)), `vym` (`VYM`), `vt` ([VT](https://investor.vanguard.com/investment-products/etfs/profile/vt)), `vxus` (`VXUS`), `vnq` (`VNQ`), `bal6040` (`AOR`), `bnd` (`BND`), `sgov` (`SGOV`) |
| **2. Consumo Defensivo, Value & Dividendos** | `8` | `ko` ([KO](https://investors.coca-colacompany.com/stock-info/dividends)), `pep` ([PEP](https://www.pepsico.com/en/investors/dividend-information)), `jnj` (`JNJ`), `pg` (`PG`), `mcd` (`MCD`), `o` (`O`), `cost` (`COST`), `brkb` (`BRK.B`) |
| **3. Big Tech, Semiconductores & Growth** | `10` | `googl` (`GOOGL`), `msft` (`MSFT`), `aapl` (`AAPL`), `amzn` (`AMZN`), `meta` (`META`), `nvda` (`NVDA`), `amd` (`AMD`), `tsla` ([TSLA](https://ir.tesla.com/)), `pltr` (`PLTR`), `nflx` (`NFLX`) |
| **4. Criptoactivos & Metales** | `6` | `btc` (`BTC-USD`), `eth` (`ETH-USD`), `sol` (`SOL-USD`), `xrp` (`XRP-USD`), `gld` (`GLD`), `slv` (`SLV`) |
| **5. Extensión Libre (Sin límite)** | `∞` | Buscador dinámico (`api_market.php?symbol=`), registro `+ Manual` (5 perfiles con `annualVol` calibrado) y modo `Personalizado` (`CUSTOM`) |

<details>
<summary>Ver tabla técnica completa de los 36 activos base (parámetros por defecto en <code>ASSET_PRESETS</code>)</summary>

| ID | Ticker | Categoría | Clase | Tasa Base | TER | Spread | Yield | Vol σ | Riesgo |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `sp500` | `VOO` | ETF / Índice | `etf_index` | `10.2%` | `0.03%` | `±2.5%` | `1.30%` | `16.5%` | `55/100` |
| `swppx` | `SWPPX` | Fondo Índice S&P | `etf_index` | `10.2%` | `0.02%` | `±2.5%` | `1.30%` | `16.5%` | `55/100` |
| `vti` | `VTI` | ETF / Total EE.UU. | `etf_index` | `10.0%` | `0.03%` | `±2.5%` | `1.35%` | `17.0%` | `56/100` |
| `qqq` | `QQQ` | ETF / Tech | `etf_index` | `13.5%` | `0.18%` | `±3.5%` | `0.60%` | `22.5%` | `68/100` |
| `schd` | `SCHD` | ETF / Dividendos | `etf_index` | `9.4%` | `0.06%` | `±2.0%` | `3.50%` | `14.5%` | `46/100` |
| `vym` | `VYM` | ETF / Dividendos | `etf_index` | `9.0%` | `0.06%` | `±2.0%` | `2.90%` | `14.8%` | `47/100` |
| `vt` | `VT` | ETF / Global | `etf_index` | `8.8%` | `0.06%` | `±2.2%` | `2.00%` | `16.2%` | `52/100` |
| `vxus` | `VXUS` | ETF / Internacional | `etf_index` | `7.5%` | `0.07%` | `±2.5%` | `3.00%` | `17.5%` | `54/100` |
| `vnq` | `VNQ` | ETF / REITs | `etf_index` | `7.8%` | `0.13%` | `±2.8%` | `3.80%` | `20.5%` | `58/100` |
| `bal6040` | `60/40` | Cartera Mixta | `etf_mixed` | `7.5%` | `0.05%` | `±1.8%` | `2.60%` | `10.8%` | `38/100` |
| `bnd` | `BND` | ETF / Bonos | `etf_mixed` | `4.5%` | `0.03%` | `±1.2%` | `4.30%` | `6.0%` | `22/100` |
| `sgov` | `SGOV` | ETF / Tesoro 0-3m | `etf_mixed` | `4.2%` | `0.09%` | `±0.6%` | `4.20%` | `1.0%` | `10/100` |
| `ko` | `KO` | Dividend King | `dividend_stock` | `8.6%` | `0.00%` | `±2.0%` | `2.26%` | `15.5%` | `44/100` |
| `pep` | `PEP` | Dividend King | `dividend_stock` | `8.9%` | `0.00%` | `±2.2%` | `4.50%` | `15.8%` | `45/100` |
| `jnj` | `JNJ` | Defensiva / Salud | `dividend_stock` | `8.2%` | `0.00%` | `±2.0%` | `3.10%` | `15.0%` | `42/100` |
| `pg` | `PG` | Dividend King | `dividend_stock` | `8.8%` | `0.00%` | `±2.0%` | `2.45%` | `15.2%` | `43/100` |
| `mcd` | `MCD` | Dividend Arist. | `dividend_stock` | `10.2%` | `0.00%` | `±2.4%` | `2.35%` | `17.5%` | `48/100` |
| `o` | `O` | REIT Mensual | `dividend_stock` | `8.0%` | `0.00%` | `±2.5%` | `5.50%` | `21.0%` | `52/100` |
| `cost` | `COST` | Retail Calidad | `dividend_stock` | `13.2%` | `0.00%` | `±3.0%` | `0.55%` | `21.5%` | `58/100` |
| `brkb` | `BRK.B` | Value / Holding | `dividend_stock` | `11.8%` | `0.00%` | `±2.5%` | `0.00%` | `18.0%` | `56/100` |
| `googl` | `GOOGL` | Big Tech / IA | `growth_stock` | `14.2%` | `0.00%` | `±4.0%` | `0.31%` | `27.5%` | `70/100` |
| `msft` | `MSFT` | Big Tech / Cloud | `growth_stock` | `15.0%` | `0.00%` | `±4.0%` | `0.70%` | `24.5%` | `66/100` |
| `aapl` | `AAPL` | Big Tech | `growth_stock` | `14.5%` | `0.00%` | `±4.0%` | `0.50%` | `26.0%` | `67/100` |
| `amzn` | `AMZN` | Big Tech | `growth_stock` | `15.5%` | `0.00%` | `±4.5%` | `0.00%` | `31.0%` | `72/100` |
| `meta` | `META` | Big Tech / IA | `growth_stock` | `15.5%` | `0.00%` | `±5.0%` | `0.35%` | `36.0%` | `74/100` |
| `nvda` | `NVDA` | Big Tech / IA | `growth_stock` | `18.0%` | `0.00%` | `±6.5%` | `0.47%` | `48.0%` | `82/100` |
| `amd` | `AMD` | Semiconductores | `growth_stock` | `16.0%` | `0.00%` | `±6.5%` | `0.00%` | `50.0%` | `84/100` |
| `tsla` | `TSLA` | Growth / Alta Vol. | `growth_stock` | `18.5%` | `0.00%` | `±8.0%` | `0.00%` | `58.0%` | `88/100` |
| `pltr` | `PLTR` | Software / IA | `growth_stock` | `17.5%` | `0.00%` | `±7.5%` | `0.00%` | `60.0%` | `86/100` |
| `nflx` | `NFLX` | Streaming / Growth | `growth_stock` | `14.8%` | `0.00%` | `±5.5%` | `0.00%` | `38.0%` | `76/100` |
| `btc` | `BTC` | Cripto / Reserva | `crypto` | `22.0%` | `0.00%` | `±12.0%` | `0.00%` | `65.0%` | `92/100` |
| `eth` | `ETH` | Cripto L1 / Staking | `crypto` | `20.0%` | `0.00%` | `±12.0%` | `3.20%` | `75.0%` | `95/100` |
| `sol` | `SOL` | Cripto L1 / Staking | `crypto` | `25.0%` | `0.00%` | `±15.0%` | `5.50%` | `88.0%` | `98/100` |
| `xrp` | `XRP` | Cripto / Pagos | `crypto` | `16.0%` | `0.00%` | `±14.0%` | `0.00%` | `85.0%` | `96/100` |
| `gld` | `GLD` | Materia Prima | `commodity` | `7.2%` | `0.40%` | `±2.5%` | `0.00%` | `15.0%` | `35/100` |
| `slv` | `SLV` | Materia Prima | `commodity` | `6.8%` | `0.50%` | `±4.0%` | `0.00%` | `26.0%` | `48/100` |

</details>

---

## 8. Estructura del Repositorio, Uso Local y Despliegue

### Contenido del repositorio

| Archivo | Propósito | ¿Necesario en producción web? |
| :--- | :--- | :---: |
| [`index.html`](./index.html) | Aplicación completa (UI bilingüe, motores determinista + Monte Carlo + Estrés + Benchmark `VOO` + Backtest DCA 120m, autocompletado inteligente, URL compartible + Auto-Save, Canvas 2D, logos **4Ruy** y **rodrigo.us** en Base64 y CSS `@media print`). | **Sí (obligatorio)** |
| [`api_market.php`](./api_market.php) | Proxy PHP multi-ventana (`1–30a`, default `10a`), cálculo de `rawCagr` / `cappedCagr` / `annualVol`, `?suggest=`, `?series=1` (deduplicado `YYYY-MM`), buscador de tickers/IPOs y caché JSON 24h. | **Sí (recomendado; sin PHP funciona la base 2026 + respaldo cripto directo)** |
| [`README.md`](./README.md) | Documentación técnica completa, especificación matemática y guía de despliegue. | No |
| [`.gitignore`](./.gitignore) | Exclusiones de cachés runtime (`market_*_cache.json`), salidas de auditoría y temporales. | No |
| [`LICENSE`](./LICENSE) | Licencia MIT oficial del proyecto. | No |

*Los 3 logos de marca (**4Ruy** y **rodrigo.us**) ya vienen embebidos como Data URIs Base64 dentro de [`index.html`](./index.html), por lo que no se requieren binarios externos para ejecutar ni desplegar el repositorio. Archivos generados automáticamente en servidor por `api_market.php` (ignorados en Git): `market_history_cache.json`, `market_custom_cache.json` y `market_suggest_cache.json`.*

### Ejecución local

1. **Solo interfaz estática (sin PHP):**
   - Abre [`index.html`](./index.html) directamente en tu navegador, o levanta un servidor local:
     ```bash
     npx serve .
     # o con Python:
     python -m http.server 8080
     ```
   - La app funcionará con los 36 activos base verificados 2026, cálculos locales y sincronización cripto directa vía Kraken/Bitstamp/Binance.US al pulsar **Sincronizar** o cambiar la ventana histórica.
2. **Con backend PHP completo (igual a producción):**
   ```bash
   php -S 127.0.0.1:8080
   ```
   - Visita `http://127.0.0.1:8080/index.html` y verifica el endpoint en `http://127.0.0.1:8080/api_market.php?years=10`.

### Despliegue en DreamHost (o cualquier hosting Apache/Nginx + PHP 7.4+ / 8.x)

1. Sube **únicamente [`index.html`](./index.html) y [`api_market.php`](./api_market.php)** a la misma carpeta pública (ej. `/4ruy.com/apps/wealthlab/` o `/tudominio.com/simulador/`).
2. Verifica en el navegador que `https://tudominio.com/simulador/api_market.php?years=10` devuelva JSON válido con `"status": "ok"` y `"liveCount": 36`. *(Si la carpeta no tiene permisos de escritura, PHP usará automáticamente `sys_get_temp_dir()`).*
3. Abre `https://tudominio.com/simulador/`: el sincronizador actualizará los 36 activos + cualquier ticker guardado del visitante sin pedir claves.
4. *(Nota GitHub Pages: GitHub Pages sirve archivos estáticos y no ejecuta PHP, por lo que `api_market.php` solo corre en hostings PHP como DreamHost).*

---

## 9. Seguridad, Diseño Visual y Matriz de Auditoría QA (`100 / 100`)

- **Seguridad y robustez:** saneamiento `escapeHtml()` en todos los textos dinámicos (nombre de cliente, tickers buscados/manuales, tooltips), acotamiento estricto `clampNum()`, validación de símbolo por regex `/^[A-Z0-9.\-\^=]{1,12}$/`, caché en disco con `LOCK_EX` y límite de 1,000 entradas, `error_reporting(0)` + ausencia intencional de etiqueta de cierre `?>` en PHP para prevenir corrupción de JSON.
- **Sistema de diseño nativo `4Ruy × rodrigo.us`:** topbar oscura `#050C1F` (`4RUY LAB`), masthead editorial blanco `#FFFFFF` con logo `4Ruy`, franja de firma `#052467 → #0052FF → #00B4D8`, acento `#00873E`, riel horizontal compacto en móvil y cero colores genéricos heredados.

| Criterio | Alcance verificado en código, Python y Chromium Headless | Puntuación |
| :--- | :--- | :---: |
| **C1. Exactitud Forward & Closed-Form** | 11 vectores canónicos + 206 casos adversariales/aleatorios en oráculo Python (error relativo máx. `~1.00e-12`, `$0.00` diff) + panel de auditoría en vivo | `10 / 10` |
| **C2. Goal-Seek, Carteras, Riesgo, Monte Carlo, Benchmark & Backtest** | 4 vectores Goal-Seek + 6 portafolios + simetría `VOL_CORR_MATRIX` + paridad `Mulberry32`/GBM (`P10`/`P50`/`P90`/Drawdown) + convergencia $\sigma=0$ + Benchmark `VOO` (Alpha/Sharpe) + Backtest 120m (`TWR`/`DD`) con deduplicación `YYYY-MM` y rechazo defensivo de velas trimestrales (`backtest_rejects_quarterly`) | `10 / 10` |
| **C3. Catálogo 36 Activos & API Unificada + `annualVol`** | Paridad 1:1 HTML/`<select>`/`$CATALOG`, default `10a`, URLs Yahoo acotadas `period1/period2` (`32a`, `1mo`) + `schemaVersion: 2`, 49 símbolos únicos en `POPULAR_SEARCH_INDEX`, `?suggest=`, `?series=1` (dedup `YYYY-MM`), `$KNOWN_CRYPTOS`, `extract_kraken_series`, `annualVol`, cero `id` HTML duplicados y sin `?>` | `10 / 10` |
| **C4. QA Funcional & Flujos Interactivos** | 7 casos rápidos, 6 frecuencias, autocompletado (`coca`/`mercado`), chips eliminables `×`, comparador A/B vivo tras sync (`refreshDefaultSavedScenarios`), URL compartible + auto-save + `Restablecer` re-sincronizando `10a`, benchmark `VOO`, Backtest, MC y 3 stress tests | `10 / 10` |
| **C5. Casos Borde, Clamping y Seguridad XSS** | Entradas negativas/extremas, tasa neta negativa ($r < \text{TER}$) sin `+-`/`$-`, override `(manual)` en desglose/Radar, coherencia en vista real (`VOO` / Costo de Esperar), parámetros URL maliciosos acotados, cero `NaN`/`Infinity`, XSS bloqueado y 0 errores JS | `10 / 10` |
| **C6. Branding 4Ruy + Atribución `rodrigo.us`** | Logos embebidos renderizados (`naturalWidth > 0`), enlaces oficiales y SHA-256 consistente | `10 / 10` |
| **C7. Aviso Legal y Descargo de Responsabilidad** | Franja superior, footer legal completo (ES/EN), propuesta copiada y visibilidad en PDF | `10 / 10` |
| **C8. Responsive en 5 Viewports (`1440..360`)** | Cero desbordamiento horizontal (`scrollWidth <= clientWidth`) en `1440`, `1024`, `768`, `390` y `360` incluyendo Backtest, Benchmark bar y botón Enlace | `10 / 10` |
| **C9. Diseño Gráfico, Marca y Canvas 2D** | Paleta 4Ruy verificada (`#052467`, `#0052FF`, `#00B4D8`, `#00873E`), píxeles activos en los 4 `<canvas>` (`main`, `mcFan`, `mcHist`, `backtest`) | `10 / 10` |
| **C10. PDF Ejecutivo & Bilingüe `ES/EN`** | `Page.printToPDF` ES y EN limpios, sidebar oculto, 4 PNGs `@2x` visibles (`#printChartImg`, `#printMcFanImg`, `#printMcHistImg`, `#printBacktestImg`), localización bidireccional de fuentes (`Yahoo (6.6y max)` ↔ `Yahoo (6.6a máx.)`) y cero fugas de idioma | `10 / 10` |

---

## 10. Historial de Versiones, Reglas de Contribución, Descargo Legal y Licencia

### Evolución del proyecto
- **v1:** Motor financiero auditado (Forward 5–30a + Goal-Seek `$1M`), conciliación `$0.00`.
- **v2:** 6 frecuencias de aportación (`52`, `26`, `24`, `12`, `4`, `1`) + tabla comparativa interactiva.
- **v3:** Catálogo inicial de 20 activos + Radar Multi-Activo.
- **v4:** Constructor de Carteras Mixtas (%), `SWPPX`, Clasificador Institucional de Riesgo (5 niveles) y sincronización API.
- **v5:** Backend DreamHost (`api_market.php`), expansión a **36 activos** (incluyendo bonos `BND`/`SGOV`), ventana configurable `1–30 años` con caché de serie completa 24h y buscador dinámico de tickers/IPOs con persistencia `localStorage`.
- **v6.1:** Sistema visual nativo **4Ruy × rodrigo.us**, aviso legal reforzado y auditoría responsive en 5 viewports.
- **v7.0:** Proceso unificado Stocks + Cripto (`Yahoo v8` + respaldo `Kraken` / `Bitstamp` / `Binance.US`), versión bilingüe completa `ES | EN`, exportación PDF ejecutiva y transparencia de rendimiento real vs. techo `35%`.
- **v8.0:** Simulación estocástica **Monte Carlo (GBM log-normal + matriz de correlación $7 \times 7$)**, cálculo de **volatilidad histórica anualizada real (`annualVol`)** en PHP y JS, 3.ª pestaña interactiva + gráfico de abanico + histograma de 20 rangos + meta probabilística opcional + **pruebas de estrés histórico (2008 / 2020 / 2022)** y propagación integral en búsquedas dinámicas, PDF y resumen copiado.
- **v9.0:** Ventana histórica predeterminada elevada a **10 años** (`1–30a`), **autocompletado inteligente por nombre o ticker** (`?suggest=` en PHP + 36 catálogo + 49 populares + chips eliminables `×`), **enlaces compartibles en URL** (`Copiar Enlace`) y **autoguardado de sesión** (`wealthlab_session_v1`), **Benchmark vs. S&P 500 (`VOO`)** con Sharpe simplificado, y sección completa de **Backtest Histórico Real (DCA mensual 120m + TWR + Drawdown)** conectada a series reales (`?series=1`).
- **v9.0.1:** Endurecimiento de exactitud matemática y consistencia UI: deduplicación mensual estricta (`YYYY-MM`, conservando el último cierre mensual) en `extract_yahoo_series()`, `extract_kraken_series()` y `runHistoricalBacktest`; coherencia completa en vista real (`viewMode = 'real'`) para Benchmark S&P 500 (`VOO`) y Costo de Esperar; propagación exacta de override manual de tasa/TER (`(manual)`) en desglose de cartera y Radar Multi-Activo; formateo con signo exacto (`fmtSignedUSD` / `fmtSignedCompactUSD`) cuando $r < \text{TER}$; limpieza de duplicados en `POPULAR_SEARCH_INDEX` (49 símbolos únicos) y validación adversarial ampliada a 206 vectores (error relativo máx. `~1.00e-12`).
- **v9.0.2 (Actual — 100/100):** Corrección integral de velas Yahoo y sincronización UX en vivo: reemplazo de rango abierto por ventana acotada `period1/period2` de `32` años (`build_yahoo_monthly_url()` en `api_market.php` + `fetchEquityCagr` en `index.html`) para evitar la degradación automática a velas trimestrales (`3mo`) en acciones históricas (`KO`, `JNJ`, `PG`); invalidación automática con `schemaVersion: 2` en cachés JSON del servidor; guardia de continuidad mensual estricta (`dMonths === 1` + tramo contiguo final) en `FinancialEngine.runHistoricalBacktest`; actualización reactiva del comparador A/B precargado tras sincronizar (`refreshDefaultSavedScenarios()`); restablecimiento limpio con `restoreBuiltInAssetDefaults()` y re-sincronización automática de `10a` al pulsar **Restablecer**; y localización bidireccional de etiquetas de fuente (`formatSourceLabel()`, traduciendo `Yahoo (6.6a máx.)` ↔ `Yahoo (6.6y max)`).

### Reglas críticas para contribuciones o mantenimiento futuro
1. **Paridad 1 a 1 del catálogo:** todo nuevo activo base debe existir con la misma clave en `ASSET_PRESETS`, `<select id="selectAssetCatalog">` y `$CATALOG`.
2. **No cerrar `?>` en `api_market.php`:** evita que espacios en blanco rompan la salida JSON.
3. **Sin campos de API key obligatorios para el cliente final** ni dependencias externas / CDNs en `index.html`.
4. **Auditar tras editar:** tras modificar [`index.html`](./index.html) o [`api_market.php`](./api_market.php), verificar la matriz QA (`>= 90/100`, objetivo `100/100`), conciliación `$0.00` y consistencia con [`README.md`](./README.md).

### Descargo de Responsabilidad y Limitación de Responsabilidad
1. **Propósito informativo y educativo:** 4Ruy WealthLab modela escenarios hipotéticos con fines exclusivamente educativos e ilustrativos.
2. **No es asesoría financiera:** Ningún resultado, puntaje de riesgo, porcentaje de probabilidad Monte Carlo o simulación de estrés constituye asesoría financiera, fiscal, contable o legal, ni oferta o recomendación para comprar, mantener o vender valores o criptoactivos.
3. **Limitaciones del modelo:** Los retornos pasados y modelos log-normales (*GBM*) no garantizan resultados futuros y no capturan comisiones de bróker, *slippage*, eventos extremos no gaussianos (*tail risk*) o regímenes fiscales particulares. Toda inversión conlleva riesgo de pérdida parcial o total del capital.
4. **Exención de responsabilidad:** **4Ruy.com**, **Rodrigo Ernesto Hernández** y **rodrigo.us** no asumen responsabilidad alguna por decisiones financieras, pérdidas o daños derivados del uso o interpretación de este software.

### Licencia
Publicado bajo licencia **MIT** — consulta el archivo [`LICENSE`](./LICENSE).  
**Autoría:** [4Ruy.com](https://www.4ruy.com/) · Arquitectura y desarrollo por **Rodrigo Ernesto Hernández** ([rodrigo.us](https://rodrigo.us/)).
