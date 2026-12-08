<?php
/**
 * WealthLab Pro — Proxy & Caché de Rendimientos Históricos Multi-Ventana (DreamHost PHP)
 *
 * Coloca este archivo junto a index.html en la misma carpeta de tu hosting DreamHost.
 *
 * Modos de uso:
 * 1) Catálogo base (36 activos) con ventana histórica configurable (1 a 30 años, por defecto 10):
 *    GET api_market.php                 (CAGR de 10 años, desde caché 24h)
 *    GET api_market.php?years=10        (CAGR de 10 años, cálculo instantáneo desde caché 24h)
 *    GET api_market.php?years=20        (CAGR de 20 años; si un activo tiene menos historia, usa su máximo real)
 *    GET api_market.php?years=30&force=1 (refresco forzado con enfriamiento mínimo de 60s)
 *
 * 2) Búsqueda dinámica de CUALQUIER ticker (stocks, ETFs, fondos, IPOs recientes, cripto):
 *    GET api_market.php?symbol=PLTR&years=10
 *    GET api_market.php?symbol=ANT&years=10
 *    - Valida estrictamente el símbolo (/^[A-Z0-9.\-\^=]{1,12}$/).
 *    - Guarda hasta 1,000 tickers personalizados en caché por 24 horas (con purga automática).
 *
 * 3) Autocompletado inteligente por nombre o símbolo:
 *    GET api_market.php?suggest=coca%20cola
 *    - Devuelve hasta 8 coincidencias normalizadas (EQUITY, ETF, MUTUALFUND, CRYPTOCURRENCY, INDEX) con caché 12h.
 *
 * 4) Series mensuales alineadas para Backtesting Histórico Real:
 *    GET api_market.php?series=1&ids=btc,schd,ko,swppx,googl&years=10
 */

error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=1800');
header('X-Content-Type-Options: nosniff');

$CACHE_TTL_SECONDS = 86400;      // 24 horas
$SUGGEST_TTL_SECONDS = 43200;    // 12 horas
$FORCE_COOLDOWN_SECONDS = 60;    // Mínimo 60s entre refrescos forzados
$HTTP_TIMEOUT_SECONDS = 9;
$CACHE_SCHEMA_VERSION = 2;       // v2: ventanas mensuales acotadas period1/period2 (evita degradación 3mo de Yahoo)

$cacheDir = is_writable(__DIR__) ? __DIR__ : rtrim(sys_get_temp_dir(), '/\\');
$historyCacheFile = $cacheDir . '/market_history_cache.json';
$customCacheFile = $cacheDir . '/market_custom_cache.json';
$suggestCacheFile = $cacheDir . '/market_suggest_cache.json';

$requestedYears = isset($_GET['years']) && is_numeric($_GET['years'])
    ? (int)round((float)$_GET['years'])
    : 10;
$requestedYears = max(1, min(30, $requestedYears));

$CATALOG = [
    'sp500'   => ['yahoo' => 'VOO',     'cc' => null,  'type' => 'equity'],
    'swppx'   => ['yahoo' => 'SWPPX',   'cc' => null,  'type' => 'equity'],
    'vti'     => ['yahoo' => 'VTI',     'cc' => null,  'type' => 'equity'],
    'qqq'     => ['yahoo' => 'QQQ',     'cc' => null,  'type' => 'equity'],
    'schd'    => ['yahoo' => 'SCHD',    'cc' => null,  'type' => 'equity'],
    'vym'     => ['yahoo' => 'VYM',     'cc' => null,  'type' => 'equity'],
    'vt'      => ['yahoo' => 'VT',      'cc' => null,  'type' => 'equity'],
    'vxus'    => ['yahoo' => 'VXUS',    'cc' => null,  'type' => 'equity'],
    'vnq'     => ['yahoo' => 'VNQ',     'cc' => null,  'type' => 'equity'],
    'bal6040' => ['yahoo' => 'AOR',     'cc' => null,  'type' => 'equity'],
    'bnd'     => ['yahoo' => 'BND',     'cc' => null,  'type' => 'equity'],
    'sgov'    => ['yahoo' => 'SGOV',    'cc' => null,  'type' => 'equity'],
    'ko'      => ['yahoo' => 'KO',      'cc' => null,  'type' => 'equity'],
    'pep'     => ['yahoo' => 'PEP',     'cc' => null,  'type' => 'equity'],
    'jnj'     => ['yahoo' => 'JNJ',     'cc' => null,  'type' => 'equity'],
    'pg'      => ['yahoo' => 'PG',      'cc' => null,  'type' => 'equity'],
    'mcd'     => ['yahoo' => 'MCD',     'cc' => null,  'type' => 'equity'],
    'o'       => ['yahoo' => 'O',       'cc' => null,  'type' => 'equity'],
    'cost'    => ['yahoo' => 'COST',    'cc' => null,  'type' => 'equity'],
    'brkb'    => ['yahoo' => 'BRK-B',   'cc' => null,  'type' => 'equity'],
    'googl'   => ['yahoo' => 'GOOGL',   'cc' => null,  'type' => 'equity'],
    'msft'    => ['yahoo' => 'MSFT',    'cc' => null,  'type' => 'equity'],
    'aapl'    => ['yahoo' => 'AAPL',    'cc' => null,  'type' => 'equity'],
    'amzn'    => ['yahoo' => 'AMZN',    'cc' => null,  'type' => 'equity'],
    'meta'    => ['yahoo' => 'META',    'cc' => null,  'type' => 'equity'],
    'nvda'    => ['yahoo' => 'NVDA',    'cc' => null,  'type' => 'equity'],
    'amd'     => ['yahoo' => 'AMD',     'cc' => null,  'type' => 'equity'],
    'tsla'    => ['yahoo' => 'TSLA',    'cc' => null,  'type' => 'equity'],
    'pltr'    => ['yahoo' => 'PLTR',    'cc' => null,  'type' => 'equity'],
    'nflx'    => ['yahoo' => 'NFLX',    'cc' => null,  'type' => 'equity'],
    'btc'     => ['yahoo' => 'BTC-USD', 'cc' => 'BTC', 'type' => 'crypto'],
    'eth'     => ['yahoo' => 'ETH-USD', 'cc' => 'ETH', 'type' => 'crypto'],
    'sol'     => ['yahoo' => 'SOL-USD', 'cc' => 'SOL', 'type' => 'crypto'],
    'xrp'     => ['yahoo' => 'XRP-USD', 'cc' => 'XRP', 'type' => 'crypto'],
    'gld'     => ['yahoo' => 'GLD',     'cc' => null,  'type' => 'equity'],
    'slv'     => ['yahoo' => 'SLV',     'cc' => null,  'type' => 'equity'],
];

$KNOWN_CRYPTOS = [
    'BTC', 'ETH', 'SOL', 'XRP', 'ADA', 'DOGE', 'AVAX', 'BNB', 'DOT', 'LINK',
    'MATIC', 'POL', 'SHIB', 'LTC', 'BCH', 'TRX', 'TON', 'SUI', 'APT', 'ARB',
    'OP', 'NEAR', 'UNI', 'AAVE', 'ATOM', 'XLM', 'HBAR', 'ICP', 'FIL', 'ALGO',
    'VET', 'INJ', 'RENDER', 'PEPE', 'BONK', 'WIF', 'XMR', 'KAS', 'SEI', 'TIA',
];

/**
 * Descarga múltiples URLs en paralelo usando curl_multi (con respaldo secuencial).
 */
function fetch_urls_parallel($urlMap, $timeoutSeconds) {
    $responses = [];
    $headers = [
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        'Accept: application/json,text/plain,*/*',
        'Accept-Language: en-US,en;q=0.9',
    ];

    if (function_exists('curl_multi_init') && function_exists('curl_init')) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($urlMap as $key => $url) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_TIMEOUT        => $timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_ENCODING       => '',
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }

        $active = null;
        do {
            $mrc = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.25);
            }
        } while ($active && $mrc === CURLM_OK);

        foreach ($handles as $key => $ch) {
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            $responses[$key] = ($httpCode >= 200 && $httpCode < 300 && is_string($body) && $body !== '') ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $responses;
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => $timeoutSeconds,
            'header'  => implode("\r\n", $headers) . "\r\n",
        ],
    ]);
    foreach ($urlMap as $key => $url) {
        $body = @file_get_contents($url, false, $ctx);
        $responses[$key] = (is_string($body) && $body !== '') ? $body : null;
    }
    return $responses;
}

/**
 * Construye URL de Yahoo Finance v8 Chart con ventana acotada de 32 años (period1/period2)
 * para garantizar velas mensuales reales (interval=1mo) incluso en acciones muy antiguas
 * (ej. KO, JNJ, PG) donde el rango máximo sin cota es degradado automáticamente por Yahoo a velas trimestrales (3mo).
 */
function build_yahoo_monthly_url($yahooSymbol, $nowTs = null) {
    $p2 = ($nowTs !== null) ? (int)$nowTs : time();
    $p1 = $p2 - (int)round(32 * 365.25 * 86400);
    return 'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($yahooSymbol)
        . '?period1=' . $p1 . '&period2=' . $p2 . '&interval=1mo';
}

/**
 * Extrae serie compacta [[ts, adjclose], ...] de Yahoo Finance v8 Chart (hasta 35 años mensuales).
 */
function extract_yahoo_series($jsonStr) {
    if (!$jsonStr) {
        return null;
    }
    $data = json_decode($jsonStr, true);
    if (!is_array($data) || empty($data['chart']['result'][0])) {
        return null;
    }
    $res = $data['chart']['result'][0];
    $meta = isset($res['meta']) && is_array($res['meta']) ? $res['meta'] : [];
    $timestamps = isset($res['timestamp']) && is_array($res['timestamp']) ? $res['timestamp'] : [];
    $adjList = isset($res['indicators']['adjclose'][0]['adjclose']) && is_array($res['indicators']['adjclose'][0]['adjclose'])
        ? $res['indicators']['adjclose'][0]['adjclose']
        : null;
    $closeList = isset($res['indicators']['quote'][0]['close']) && is_array($res['indicators']['quote'][0]['close'])
        ? $res['indicators']['quote'][0]['close']
        : [];
    $prices = $adjList !== null ? $adjList : $closeList;

    $series = [];
    $monthIndex = [];
    $n = count($prices);
    $cutoffTs = time() - (int)(35 * 365.25 * 86400);
    for ($i = 0; $i < $n; $i++) {
        $p = $prices[$i];
        $ts = isset($timestamps[$i]) && is_numeric($timestamps[$i]) ? (int)$timestamps[$i] : null;
        if (is_numeric($p) && (float)$p > 0 && $ts !== null && $ts >= $cutoffTs) {
            $mk = gmdate('Y-m', $ts);
            $pt = [$ts, round((float)$p, 4)];
            if (isset($monthIndex[$mk])) {
                $existingIdx = $monthIndex[$mk];
                if ($ts >= $series[$existingIdx][0]) {
                    $series[$existingIdx] = $pt;
                }
            } else {
                $monthIndex[$mk] = count($series);
                $series[] = $pt;
            }
        }
    }
    return ['series' => $series, 'meta' => $meta];
}

/**
 * Mapea símbolo de cripto al par estándar en Kraken Public API.
 */
function kraken_pair_for_coin($coin) {
    $c = strtoupper(trim((string)$coin));
    if ($c === 'BTC') return 'XBTUSD';
    if ($c === 'DOGE') return 'XDGUSD';
    return $c . 'USD';
}

/**
 * Extrae serie mensual compacta [[ts, close], ...] desde Kraken Public OHLC (velas de 15d, 13+ años en BTC).
 */
function extract_kraken_series($jsonStr) {
    if (!$jsonStr) {
        return null;
    }
    $data = json_decode($jsonStr, true);
    if (!is_array($data) || !empty($data['error']) || empty($data['result']) || !is_array($data['result'])) {
        return null;
    }
    $rows = null;
    foreach ($data['result'] as $k => $v) {
        if ($k !== 'last' && is_array($v)) {
            $rows = $v;
            break;
        }
    }
    if (!$rows || count($rows) < 2) {
        return null;
    }
    $series = [];
    $lastMonthKey = '';
    foreach ($rows as $row) {
        if (isset($row[0], $row[4]) && is_numeric($row[0]) && is_numeric($row[4]) && (float)$row[4] > 0) {
            $ts = (int)$row[0];
            $mk = gmdate('Y-m', $ts);
            if ($mk !== $lastMonthKey) {
                $series[] = [$ts, round((float)$row[4], 4)];
                $lastMonthKey = $mk;
            }
        }
    }
    $lastRow = $rows[count($rows) - 1];
    if (isset($lastRow[0], $lastRow[4]) && is_numeric($lastRow[0]) && is_numeric($lastRow[4]) && (float)$lastRow[4] > 0) {
        $lastTs = (int)$lastRow[0];
        $lastMk = gmdate('Y-m', $lastTs);
        $lastPt = [$lastTs, round((float)$lastRow[4], 4)];
        if ($lastMk === $lastMonthKey && !empty($series)) {
            $series[count($series) - 1] = $lastPt;
        } else {
            $series[] = $lastPt;
        }
    }
    return count($series) >= 12 ? ['series' => $series, 'meta' => []] : null;
}

/**
 * Extrae serie mensual compacta [[ts, close], ...] desde Binance.US klines (1M, hasta 360 meses).
 */
function extract_binance_us_series($jsonStr) {
    if (!$jsonStr) {
        return null;
    }
    $rows = json_decode($jsonStr, true);
    if (!is_array($rows) || isset($rows['code']) || count($rows) < 12) {
        return null;
    }
    $series = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row[0], $row[4]) && is_numeric($row[0]) && is_numeric($row[4]) && (float)$row[4] > 0) {
            $series[] = [(int)floor((float)$row[0] / 1000.0), round((float)$row[4], 4)];
        }
    }
    return count($series) >= 12 ? ['series' => $series, 'meta' => []] : null;
}

/**
 * Calcula el CAGR exacto para una ventana solicitada ($requestedYears) sobre una serie [[ts, price], ...].
 * Si el activo tiene menos historia que la ventana pedida, usa automáticamente su máximo disponible.
 */
function compute_cagr_from_series($series, $ticker, $requestedYears, $sourceBase, $nowIso) {
    $count = is_array($series) ? count($series) : 0;
    if ($count < 2) {
        return null;
    }
    $last = $series[$count - 1];
    $lastTs = (int)$last[0];
    $lastPrice = (float)$last[1];
    if ($lastPrice <= 0) {
        return null;
    }

    $targetStartTs = $lastTs - (int)round($requestedYears * 365.25 * 86400);
    // Buscar el punto más cercano a targetStartTs (si el activo es más joven, toma el primer punto disponible)
    $startIdx = 0;
    $bestDiff = abs((int)$series[0][0] - $targetStartTs);
    for ($i = 1; $i < $count - 1; $i++) {
        $diff = abs((int)$series[$i][0] - $targetStartTs);
        if ($diff < $bestDiff) {
            $bestDiff = $diff;
            $startIdx = $i;
        }
    }

    $start = $series[$startIdx];
    $startTs = (int)$start[0];
    $startPrice = (float)$start[1];
    $actualYears = ($lastTs - $startTs) / (365.25 * 86400.0);

    if ($startPrice <= 0 || $actualYears < 0.8) {
        return null;
    }

    $cagr = (pow($lastPrice / $startPrice, 1.0 / $actualYears) - 1.0) * 100.0;
    if (!is_finite($cagr)) {
        return null;
    }

    $rawCagr = round(min(80.0, max(0.0, $cagr)), 2);
    $cappedCagr = round(min(35.0, max(2.0, $cagr)), 2);
    $isMaxAvailable = ($actualYears < ($requestedYears - 0.6));
    $yearsRounded = round($actualYears, 1);
    $windowLabel = $isMaxAvailable ? ($yearsRounded . 'a máx.') : ($requestedYears . 'a');

    $logReturns = [];
    $dts = [];
    for ($i = $startIdx + 1; $i < $count; $i++) {
        $t0 = (int)$series[$i - 1][0];
        $p0 = (float)$series[$i - 1][1];
        $t1 = (int)$series[$i][0];
        $p1 = (float)$series[$i][1];
        $dtYears = ($t1 - $t0) / (365.25 * 86400.0);
        if ($p0 > 0 && $p1 > 0 && $dtYears > 0.01) {
            $logReturns[] = log($p1 / $p0);
            $dts[] = $dtYears;
        }
    }
    $annualVol = null;
    $nRet = count($logReturns);
    if ($nRet >= 6) {
        $meanR = array_sum($logReturns) / $nRet;
        $sumSq = 0.0;
        foreach ($logReturns as $lr) {
            $diff = $lr - $meanR;
            $sumSq += $diff * $diff;
        }
        $variance = $sumSq / ($nRet - 1);
        $meanDt = array_sum($dts) / $nRet;
        if ($meanDt > 0 && is_finite($variance)) {
            $annualVol = round(min(120.0, max(1.0, sqrt($variance / $meanDt) * 100.0)), 2);
        }
    }

    return [
        'ticker'         => $ticker,
        'rawCagr'        => $rawCagr,
        'cappedCagr'     => $cappedCagr,
        'annualVol'      => $annualVol,
        'lastPrice'      => round($lastPrice, 4),
        'yearsSpan'      => round($actualYears, 2),
        'requestedYears' => $requestedYears,
        'isMaxAvailable' => $isMaxAvailable,
        'sourceBase'     => $sourceBase,
        'source'         => $sourceBase . ' (' . $windowLabel . ')',
        'updatedAt'      => $nowIso,
    ];
}

/**
 * Busca cualquier ticker arbitrario (acciones, ETFs, IPOs recientes y criptomonedas)
 * en un solo proceso unificado (Yahoo Finance + par -USD + respaldo Kraken / Binance.US).
 */
function lookup_dynamic_symbol($symbol, $requestedYears, $timeoutSeconds, $nowIso) {
    global $KNOWN_CRYPTOS;

    $isExplicitUsdPair = (bool)preg_match('/^([A-Z0-9]{2,10})-USD$/', $symbol, $mUsd);
    $isUsdtPair = (bool)preg_match('/^([A-Z0-9]{2,10})USDT$/', $symbol, $mUsdt);
    $cryptoCoin = $isExplicitUsdPair ? $mUsd[1] : ($isUsdtPair ? $mUsdt[1] : $symbol);
    $isKnownCrypto = in_array($cryptoCoin, $KNOWN_CRYPTOS, true);

    $bestSeries = [];
    $bestMeta = [];
    $sourceBase = 'Yahoo';
    $forcedCrypto = ($isExplicitUsdPair || $isUsdtPair);

    if ($forcedCrypto) {
        $yahooPair = $cryptoCoin . '-USD';
        $url = build_yahoo_monthly_url($yahooPair);
        $bodies = fetch_urls_parallel(['yc' => $url], $timeoutSeconds);
        $ext = extract_yahoo_series($bodies['yc'] ?? null);
        if ($ext && (!empty($ext['series']) || !empty($ext['meta']))) {
            $bestSeries = $ext['series'];
            $bestMeta = $ext['meta'];
            $sourceBase = 'Yahoo';
        }
    } else {
        // Disparar en paralelo consulta de acción/ETF ($symbol) y par cripto ($symbol-USD) en una sola llamada
        $parallelUrls = [
            'eq' => build_yahoo_monthly_url($symbol),
            'cr' => build_yahoo_monthly_url($symbol . '-USD'),
        ];
        $bodies = fetch_urls_parallel($parallelUrls, $timeoutSeconds);
        $extEq = extract_yahoo_series($bodies['eq'] ?? null);
        $extCr = extract_yahoo_series($bodies['cr'] ?? null);

        if ($isKnownCrypto && $extCr && count($extCr['series']) >= 2) {
            $bestSeries = $extCr['series'];
            $bestMeta = $extCr['meta'];
            $forcedCrypto = true;
            $sourceBase = 'Yahoo';
        } elseif ($extEq && count($extEq['series']) >= 12) {
            $bestSeries = $extEq['series'];
            $bestMeta = $extEq['meta'];
            $sourceBase = 'Yahoo';
        } elseif ($extEq && (!empty($extEq['series']) || !empty($extEq['meta']))) {
            // Posible IPO reciente (<12 puntos mensuales): reintentar semanal/diario
            $bestSeries = $extEq['series'];
            $bestMeta = $extEq['meta'];
            foreach ([['range' => '1y', 'interval' => '1wk'], ['range' => '6mo', 'interval' => '1d']] as $att) {
                $attUrl = 'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($symbol)
                    . '?range=' . $att['range'] . '&interval=' . $att['interval'];
                $attBodies = fetch_urls_parallel(['q' => $attUrl], $timeoutSeconds);
                $attExt = extract_yahoo_series($attBodies['q'] ?? null);
                if ($attExt && count($attExt['series']) > count($bestSeries)) {
                    $bestSeries = $attExt['series'];
                    $bestMeta = !empty($attExt['meta']) ? $attExt['meta'] : $bestMeta;
                    if (count($bestSeries) >= 12) {
                        break;
                    }
                }
            }
            $sourceBase = 'Yahoo';
        } elseif ($extCr && (!empty($extCr['series']) || !empty($extCr['meta']))) {
            $bestSeries = $extCr['series'];
            $bestMeta = $extCr['meta'];
            $forcedCrypto = true;
            $sourceBase = 'Yahoo';
        }
    }

    // Respaldo automático Kraken + Binance.US dentro del mismo proceso unificado si Yahoo falla para cripto
    if (count($bestSeries) < 12 && ($isKnownCrypto || $forcedCrypto || (empty($bestMeta) && empty($bestSeries)))) {
        $fbUrls = [
            'kr' => 'https://api.kraken.com/0/public/OHLC?pair=' . rawurlencode(kraken_pair_for_coin($cryptoCoin)) . '&interval=21600',
            'bu' => 'https://api.binance.us/api/v3/klines?symbol=' . rawurlencode(strtoupper($cryptoCoin) . 'USDT') . '&interval=1M&limit=360',
        ];
        $fbBodies = fetch_urls_parallel($fbUrls, $timeoutSeconds);
        $krExt = extract_kraken_series($fbBodies['kr'] ?? null);
        $buExt = extract_binance_us_series($fbBodies['bu'] ?? null);
        if ($krExt && count($krExt['series']) >= 12) {
            $bestSeries = $krExt['series'];
            $bestMeta = ['instrumentType' => 'CRYPTOCURRENCY', 'shortName' => $cryptoCoin . ' / USD'];
            $forcedCrypto = true;
            $sourceBase = 'Kraken';
        } elseif ($buExt && count($buExt['series']) >= 12) {
            $bestSeries = $buExt['series'];
            $bestMeta = ['instrumentType' => 'CRYPTOCURRENCY', 'shortName' => $cryptoCoin . ' / USD'];
            $forcedCrypto = true;
            $sourceBase = 'Binance.US';
        }
    }

    if (empty($bestMeta) && empty($bestSeries)) {
        return null;
    }

    $instrumentType = strtoupper((string)($bestMeta['instrumentType'] ?? ($forcedCrypto ? 'CRYPTOCURRENCY' : 'EQUITY')));
    $displayName = (string)($bestMeta['longName'] ?? $bestMeta['shortName'] ?? $symbol);
    $lastPrice = isset($bestMeta['regularMarketPrice']) && is_numeric($bestMeta['regularMarketPrice'])
        ? round((float)$bestMeta['regularMarketPrice'], 4)
        : (!empty($bestSeries) ? round((float)$bestSeries[count($bestSeries) - 1][1], 4) : 0.0);

    $assetClass = 'growth_stock';
    $category = 'Acción / Buscada';
    $riskScore = 72;
    $spread = 4.5;

    if ($instrumentType === 'ETF') {
        $assetClass = 'etf_index';
        $category = 'ETF / Buscado';
        $riskScore = 56;
        $spread = 2.8;
    } elseif ($instrumentType === 'MUTUALFUND') {
        $assetClass = 'etf_index';
        $category = 'Fondo Índice';
        $riskScore = 54;
        $spread = 2.5;
    } elseif ($instrumentType === 'CRYPTOCURRENCY' || $forcedCrypto) {
        $instrumentType = 'CRYPTOCURRENCY';
        $assetClass = 'crypto';
        $category = 'Cripto / Buscada';
        $riskScore = 94;
        $spread = 14.0;
    }

    $outSymbol = $forcedCrypto ? $cryptoCoin : $symbol;
    $calc = compute_cagr_from_series($bestSeries, $outSymbol, $requestedYears, $sourceBase, $nowIso);
    if ($calc !== null) {
        return [
            'status'         => 'ok',
            'symbol'         => $outSymbol,
            'name'           => $displayName,
            'instrumentType' => $instrumentType,
            'category'       => $category,
            'assetClass'     => $assetClass,
            'riskScore'      => $riskScore,
            'spread'         => $spread,
            'rawCagr'        => $calc['rawCagr'],
            'cappedCagr'     => $calc['cappedCagr'],
            'annualVol'      => $calc['annualVol'],
            'lastPrice'      => $lastPrice > 0 ? $lastPrice : $calc['lastPrice'],
            'yearsSpan'      => $calc['yearsSpan'],
            'requestedYears' => $requestedYears,
            'isMaxAvailable' => $calc['isMaxAvailable'],
            'isRecentIpo'    => false,
            'sourceBase'     => $sourceBase,
            'source'         => $calc['source'],
            'series'         => $bestSeries,
            'updatedAt'      => $nowIso,
            'cached'         => false,
        ];
    }

    return [
        'status'         => 'ok',
        'symbol'         => $outSymbol,
        'name'           => $displayName,
        'instrumentType' => $instrumentType,
        'category'       => $forcedCrypto ? 'Cripto Reciente' : 'IPO Reciente / Acción',
        'assetClass'     => $assetClass,
        'riskScore'      => max($riskScore, 82),
        'spread'         => max($spread, 7.0),
        'rawCagr'        => 12.0,
        'cappedCagr'     => 12.0,
        'annualVol'      => null,
        'lastPrice'      => $lastPrice,
        'yearsSpan'      => 0.0,
        'requestedYears' => $requestedYears,
        'isMaxAvailable' => true,
        'isRecentIpo'    => true,
        'sourceBase'     => $sourceBase,
        'source'         => 'IPO Reciente (Est. 12%)',
        'series'         => $bestSeries,
        'updatedAt'      => $nowIso,
        'cached'         => false,
    ];
}

$nowTs = time();
$nowIso = gmdate('c', $nowTs);

/**
 * Carga la caché histórica del catálogo base o la refresca desde Yahoo/Kraken/Binance.US.
 */
function load_or_refresh_catalog_series($catalog, $historyCacheFile, $cacheTtl, $forceCooldown, $timeoutSec, $forceRefresh, $nowTs, $nowIso) {
    global $CACHE_SCHEMA_VERSION;
    $historyCache = null;
    if (is_file($historyCacheFile) && is_readable($historyCacheFile)) {
        $rawCache = @file_get_contents($historyCacheFile);
        if ($rawCache !== false) {
            $decoded = json_decode($rawCache, true);
            if (is_array($decoded) && isset($decoded['updatedTs'], $decoded['series']) && is_array($decoded['series'])) {
                $historyCache = $decoded;
            }
        }
    }

    $useCachedSeries = false;
    $cacheAge = 0;
    $cacheSchemaOk = false;
    if ($historyCache !== null) {
        $cacheSchemaOk = ((int)($historyCache['schemaVersion'] ?? 0) >= $CACHE_SCHEMA_VERSION);
        $cacheAge = $nowTs - (int)$historyCache['updatedTs'];
        $withinTtl = ($cacheAge >= 0 && $cacheAge < $cacheTtl);
        $withinCooldown = ($cacheAge >= 0 && $cacheAge < $forceCooldown);
        if ($cacheSchemaOk && ((!$forceRefresh && $withinTtl) || ($forceRefresh && $withinCooldown))) {
            $useCachedSeries = true;
        }
    }

    $seriesStore = [];
    $sourcesStore = [];
    $updatedIso = $nowIso;
    $updatedTsOut = $nowTs;

    if ($useCachedSeries) {
        $seriesStore = $historyCache['series'];
        $sourcesStore = $historyCache['sources'] ?? [];
        $updatedIso = $historyCache['updatedAt'] ?? $nowIso;
        $updatedTsOut = (int)$historyCache['updatedTs'];
    } else {
        $yahooUrls = [];
        foreach ($catalog as $id => $meta) {
            $yahooUrls[$id] = build_yahoo_monthly_url($meta['yahoo'], $nowTs);
        }
        $yahooBodies = fetch_urls_parallel($yahooUrls, $timeoutSec);
        $cryptoFallbackUrls = [];
        $failedCryptoIds = [];

        foreach ($catalog as $id => $meta) {
            $extracted = extract_yahoo_series($yahooBodies[$id] ?? null);
            if ($extracted !== null && count($extracted['series']) >= 12) {
                $seriesStore[$id] = $extracted['series'];
                $sourcesStore[$id] = 'Yahoo';
            } elseif ($meta['cc'] !== null) {
                $failedCryptoIds[] = $id;
                $cryptoFallbackUrls['k_' . $id] = 'https://api.kraken.com/0/public/OHLC?pair=' . rawurlencode(kraken_pair_for_coin($meta['cc'])) . '&interval=21600';
                $cryptoFallbackUrls['b_' . $id] = 'https://api.binance.us/api/v3/klines?symbol=' . rawurlencode(strtoupper($meta['cc']) . 'USDT') . '&interval=1M&limit=360';
            }
        }

        if (!empty($cryptoFallbackUrls)) {
            $fbBodies = fetch_urls_parallel($cryptoFallbackUrls, $timeoutSec);
            foreach ($failedCryptoIds as $id) {
                $krExt = extract_kraken_series($fbBodies['k_' . $id] ?? null);
                if ($krExt !== null) {
                    $seriesStore[$id] = $krExt['series'];
                    $sourcesStore[$id] = 'Kraken';
                } else {
                    $buExt = extract_binance_us_series($fbBodies['b_' . $id] ?? null);
                    if ($buExt !== null) {
                        $seriesStore[$id] = $buExt['series'];
                        $sourcesStore[$id] = 'Binance.US';
                    }
                }
            }
        }

        if ($historyCache !== null && $cacheSchemaOk && isset($historyCache['series']) && is_array($historyCache['series'])) {
            foreach ($catalog as $id => $meta) {
                if (!isset($seriesStore[$id]) && isset($historyCache['series'][$id])) {
                    $seriesStore[$id] = $historyCache['series'][$id];
                    $sourcesStore[$id] = $historyCache['sources'][$id] ?? 'Yahoo';
                }
            }
        }

        if (!empty($seriesStore)) {
            $cacheToSave = [
                'schemaVersion' => $CACHE_SCHEMA_VERSION,
                'updatedAt'     => $nowIso,
                'updatedTs'     => $nowTs,
                'series'        => $seriesStore,
                'sources'       => $sourcesStore,
            ];
            @file_put_contents($historyCacheFile, json_encode($cacheToSave, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        } elseif ($historyCache !== null) {
            $seriesStore = $historyCache['series'];
            $sourcesStore = $historyCache['sources'] ?? [];
            $updatedIso = $historyCache['updatedAt'] ?? $nowIso;
            $updatedTsOut = (int)$historyCache['updatedTs'];
            $useCachedSeries = true;
        }
    }

    return [
        'seriesStore'     => $seriesStore,
        'sourcesStore'    => $sourcesStore,
        'updatedIso'      => $updatedIso,
        'updatedTsOut'    => $updatedTsOut,
        'useCachedSeries' => $useCachedSeries,
        'cacheAge'        => $cacheAge,
    ];
}

// =========================================================================
// MODO 3: AUTOCOMPLETADO INTELIGENTE POR NOMBRE O SÍMBOLO (?suggest=QUERY)
// =========================================================================
if (isset($_GET['suggest'])) {
    $rawQuery = trim(preg_replace('/\s+/', ' ', preg_replace('/[\x00-\x1F\x7F]/', '', (string)$_GET['suggest'])));
    $qLen = strlen($rawQuery);
    if ($qLen < 2 || $qLen > 40) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'error'  => 'La búsqueda requiere entre 2 y 40 caracteres.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $cacheKey = strtolower($rawQuery);
    $suggestCache = [];
    if (is_file($suggestCacheFile) && is_readable($suggestCacheFile)) {
        $rawSugg = @file_get_contents($suggestCacheFile);
        if ($rawSugg !== false) {
            $decodedSugg = json_decode($rawSugg, true);
            if (is_array($decodedSugg)) {
                $suggestCache = $decodedSugg;
            }
        }
    }

    if (isset($suggestCache[$cacheKey]['updatedTs']) && ($nowTs - (int)$suggestCache[$cacheKey]['updatedTs']) < $SUGGEST_TTL_SECONDS) {
        echo json_encode([
            'status'  => 'ok',
            'query'   => $rawQuery,
            'cached'  => true,
            'results' => $suggestCache[$cacheKey]['results'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $searchUrl = 'https://query2.finance.yahoo.com/v1/finance/search?q=' . rawurlencode($rawQuery) . '&quotesCount=10&newsCount=0&enableFuzzyQuery=false';
    $searchResp = fetch_urls_parallel(['s' => $searchUrl], $HTTP_TIMEOUT_SECONDS);
    $results = [];
    if (!empty($searchResp['s'])) {
        $jsonS = json_decode($searchResp['s'], true);
        $quotes = is_array($jsonS) && !empty($jsonS['quotes']) && is_array($jsonS['quotes']) ? $jsonS['quotes'] : [];
        $allowedTypes = ['EQUITY', 'ETF', 'MUTUALFUND', 'CRYPTOCURRENCY', 'INDEX'];
        $seenSym = [];
        foreach ($quotes as $item) {
            $qType = strtoupper((string)($item['quoteType'] ?? ''));
            $sym = strtoupper(trim((string)($item['symbol'] ?? '')));
            if (!in_array($qType, $allowedTypes, true) || !preg_match('/^[A-Z0-9.\-\^=]{1,12}$/', $sym)) {
                continue;
            }
            if (isset($seenSym[$sym])) {
                continue;
            }
            $seenSym[$sym] = true;
            $name = trim((string)($item['shortname'] ?? $item['longname'] ?? $sym));
            if ($qType === 'CRYPTOCURRENCY') {
                $cls = 'crypto';
            } elseif ($qType === 'ETF' || $qType === 'MUTUALFUND' || $qType === 'INDEX') {
                $cls = 'etf_index';
            } else {
                $cls = 'growth_stock';
            }
            $results[] = [
                'symbol'     => $sym,
                'name'       => $name !== '' ? $name : $sym,
                'quoteType'  => $qType,
                'assetClass' => $cls,
                'exchange'   => (string)($item['exchDisp'] ?? $item['exchange'] ?? ''),
            ];
            if (count($results) >= 8) {
                break;
            }
        }
    }

    $suggestCache[$cacheKey] = ['updatedTs' => $nowTs, 'results' => $results];
    foreach ($suggestCache as $k => $v) {
        if (!isset($v['updatedTs']) || ($nowTs - (int)$v['updatedTs']) >= $SUGGEST_TTL_SECONDS) {
            unset($suggestCache[$k]);
        }
    }
    if (count($suggestCache) > 500) {
        $suggestCache = array_slice($suggestCache, -500, null, true);
    }
    @file_put_contents($suggestCacheFile, json_encode($suggestCache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

    echo json_encode([
        'status'  => 'ok',
        'query'   => $rawQuery,
        'cached'  => false,
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// =========================================================================
// MODO 4: SERIES MENSUALES ALINEADAS PARA BACKTESTING (?series=1&ids=...&years=10)
// =========================================================================
if (isset($_GET['series']) && ((string)$_GET['series'] === '1' || (string)$_GET['series'] === 'true')) {
    $rawIds = isset($_GET['ids']) ? explode(',', (string)$_GET['ids']) : [];
    $reqIds = [];
    foreach ($rawIds as $rid) {
        $cleanId = trim($rid);
        if ($cleanId !== '' && preg_match('/^[a-zA-Z0-9.\-\^=_]{1,16}$/', $cleanId)) {
            $reqIds[] = $cleanId;
        }
        if (count($reqIds) >= 12) {
            break;
        }
    }
    if (!in_array('sp500', $reqIds, true)) {
        $reqIds[] = 'sp500';
    }

    $catState = load_or_refresh_catalog_series(
        $CATALOG,
        $historyCacheFile,
        $CACHE_TTL_SECONDS,
        $FORCE_COOLDOWN_SECONDS,
        $HTTP_TIMEOUT_SECONDS,
        false,
        $nowTs,
        $nowIso
    );

    $customCache = [];
    if (is_file($customCacheFile) && is_readable($customCacheFile)) {
        $rawCustom = @file_get_contents($customCacheFile);
        if ($rawCustom !== false) {
            $dec = json_decode($rawCustom, true);
            if (is_array($dec)) {
                $customCache = $dec;
            }
        }
    }

    $outSeries = [];
    $outSources = [];
    foreach ($reqIds as $rid) {
        $lowId = strtolower($rid);
        $rawS = null;
        $src = 'Yahoo';
        if (isset($catState['seriesStore'][$lowId])) {
            $rawS = $catState['seriesStore'][$lowId];
            $src = $catState['sourcesStore'][$lowId] ?? 'Yahoo';
        } else {
            $symGuess = strtoupper(strpos($lowId, 'usr_') === 0 ? substr($lowId, 4) : $rid);
            if (isset($customCache[$symGuess]['series']) && is_array($customCache[$symGuess]['series'])) {
                $rawS = $customCache[$symGuess]['series'];
                $src = $customCache[$symGuess]['sourceBase'] ?? 'Yahoo';
            }
        }
        if (is_array($rawS) && count($rawS) >= 12) {
            $endTs = (int)$rawS[count($rawS) - 1][0];
            $targetStartTs = $endTs - ($requestedYears * 31557600);
            $startIdx = 0;
            for ($i = 0; $i < count($rawS); $i++) {
                if ((int)$rawS[$i][0] >= $targetStartTs) {
                    $startIdx = max(0, $i - 2);
                    break;
                }
            }
            $outSeries[$lowId] = array_slice($rawS, $startIdx);
            $outSources[$lowId] = $src;
        }
    }

    echo json_encode([
        'status'         => !empty($outSeries) ? 'ok' : 'degraded',
        'requestedYears' => $requestedYears,
        'updatedAt'      => $catState['updatedIso'],
        'series'         => $outSeries,
        'sources'        => $outSources,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// =========================================================================
// MODO 2: BÚSQUEDA DINÁMICA POR ?symbol=TICKER&years=N
// =========================================================================
if (isset($_GET['symbol']) && trim((string)$_GET['symbol']) !== '') {
    $symbol = strtoupper(trim((string)$_GET['symbol']));
    if (!preg_match('/^[A-Z0-9.\-\^=]{1,12}$/', $symbol)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'error'  => 'Símbolo inválido. Usa letras, números, punto o guion (ej. ANT, PLTR, VTI, BTC-USD).',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $customCache = [];
    if (is_file($customCacheFile) && is_readable($customCacheFile)) {
        $rawCustom = @file_get_contents($customCacheFile);
        if ($rawCustom !== false) {
            $decoded = json_decode($rawCustom, true);
            if (is_array($decoded)) {
                $customCache = $decoded;
            }
        }
    }

    // Si existe en caché vigente (<24h) con esquema v2, recalcular al vuelo para el ?years= solicitado
    if (isset($customCache[$symbol]['updatedTs']) && (int)($customCache[$symbol]['schemaVersion'] ?? 0) >= $CACHE_SCHEMA_VERSION) {
        $age = $nowTs - (int)$customCache[$symbol]['updatedTs'];
        if ($age >= 0 && $age < $CACHE_TTL_SECONDS) {
            $hit = $customCache[$symbol];
            if (!empty($hit['series']) && is_array($hit['series'])) {
                $cachedSrcBase = $hit['sourceBase'] ?? 'Yahoo';
                $recalc = compute_cagr_from_series($hit['series'], $hit['symbol'] ?? $symbol, $requestedYears, $cachedSrcBase, $hit['updatedAt'] ?? $nowIso);
                if ($recalc !== null) {
                    $hit['rawCagr'] = $recalc['rawCagr'];
                    $hit['cappedCagr'] = $recalc['cappedCagr'];
                    $hit['annualVol'] = $recalc['annualVol'];
                    $hit['yearsSpan'] = $recalc['yearsSpan'];
                    $hit['requestedYears'] = $requestedYears;
                    $hit['isMaxAvailable'] = $recalc['isMaxAvailable'];
                    $hit['source'] = $recalc['source'];
                }
            }
            unset($hit['series']);
            $hit['cached'] = true;
            echo json_encode($hit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
    }

    $found = lookup_dynamic_symbol($symbol, $requestedYears, $HTTP_TIMEOUT_SECONDS, $nowIso);
    if ($found === null) {
        http_response_code(404);
        echo json_encode([
            'status' => 'not_found',
            'symbol' => $symbol,
            'error'  => 'No se encontraron datos de mercado para ' . $symbol . '. Puedes agregarlo manualmente con tu rendimiento estimado.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $found['schemaVersion'] = $CACHE_SCHEMA_VERSION;
    $found['updatedTs'] = $nowTs;
    $customCache[$symbol] = $found;

    // Purgar entradas expiradas (>24h) y mantener máximo 1,000 tickers personalizados
    foreach ($customCache as $k => $v) {
        if (!isset($v['updatedTs']) || ($nowTs - (int)$v['updatedTs']) >= $CACHE_TTL_SECONDS) {
            unset($customCache[$k]);
        }
    }
    if (count($customCache) > 1000) {
        $customCache = array_slice($customCache, -1000, null, true);
    }
    @file_put_contents($customCacheFile, json_encode($customCache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

    unset($found['series']);
    echo json_encode($found, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// =========================================================================
// MODO 1: CATÁLOGO BASE DE 36 ACTIVOS CON VENTANA HISTÓRICA CONFIGURABLE (1-30 AÑOS)
// =========================================================================
$forceRefresh = isset($_GET['force']) && ($_GET['force'] === '1' || $_GET['force'] === 'true');
$catState = load_or_refresh_catalog_series(
    $CATALOG,
    $historyCacheFile,
    $CACHE_TTL_SECONDS,
    $FORCE_COOLDOWN_SECONDS,
    $HTTP_TIMEOUT_SECONDS,
    $forceRefresh,
    $nowTs,
    $nowIso
);
$seriesStore = $catState['seriesStore'];
$sourcesStore = $catState['sourcesStore'];
$updatedIso = $catState['updatedIso'];
$updatedTsOut = $catState['updatedTsOut'];
$useCachedSeries = $catState['useCachedSeries'];
$cacheAge = $catState['cacheAge'];

$assetsOut = [];
$liveCount = 0;
foreach ($CATALOG as $id => $meta) {
    if (!isset($seriesStore[$id])) {
        continue;
    }
    $srcBase = $sourcesStore[$id] ?? 'Yahoo';
    $entry = compute_cagr_from_series($seriesStore[$id], $meta['yahoo'], $requestedYears, $srcBase, $updatedIso);
    if ($entry !== null) {
        $assetsOut[$id] = $entry;
        $liveCount++;
    }
}

$payload = [
    'status'          => $liveCount > 0 ? 'ok' : 'degraded',
    'cached'          => $useCachedSeries,
    'cacheAgeSeconds' => $useCachedSeries ? $cacheAge : 0,
    'requestedYears'  => $requestedYears,
    'updatedAt'       => $updatedIso,
    'updatedTs'       => $updatedTsOut,
    'ttlSeconds'      => $CACHE_TTL_SECONDS,
    'liveCount'       => $liveCount,
    'total'           => count($CATALOG),
    'assets'          => $assetsOut,
];

echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);