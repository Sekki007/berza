<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

if (!function_exists('priceEstimate')) {
    mobileApiJson(['ok' => false, 'error' => 'unavailable'], 503);
}

$modelParam = trim((string)($_GET['model'] ?? ''));

if ($modelParam === '') {
    $options = priceEstimateModelOptions();
    $modelsOut = [];
    foreach ($options as $opt) {
        $catModel = function_exists('phoneCatalogModel') ? phoneCatalogModel($opt['id']) : null;
        $storages = [];
        if (is_array($catModel)) {
            foreach ((array)($catModel['variants'] ?? []) as $v) {
                $st = trim((string)($v['storage'] ?? ''));
                if ($st !== '' && !in_array($st, $storages, true)) {
                    $storages[] = $st;
                }
            }
        }
        $modelsOut[] = [
            'id' => (string)$opt['id'],
            'brand' => (string)$opt['brand'],
            'name' => (string)$opt['name'],
            'label' => trim((string)$opt['brand'] . ' ' . (string)$opt['name']),
            'count' => (int)$opt['count'],
            'storages' => $storages !== [] ? $storages : ['64GB', '128GB', '256GB', '512GB'],
        ];
    }

    $condOut = [];
    foreach (priceEstimateConditions() as $k => $meta) {
        $condOut[] = ['key' => (string)$k, 'label' => (string)($meta['label'] ?? $k)];
    }
    $batOut = [];
    foreach (priceEstimateBatteryBands() as $k => $meta) {
        $batOut[] = ['key' => (string)$k, 'label' => (string)($meta['label'] ?? $k)];
    }
    $adjOut = [];
    foreach (priceEstimateAdjustments() as $k => $meta) {
        $adjOut[] = [
            'key' => (string)$k,
            'label' => (string)($meta['label'] ?? $k),
            'group' => (string)($meta['group'] ?? 'extra'),
            'pct' => (int)round(((float)($meta['pct'] ?? 0)) * 100),
        ];
    }

    mobileApiJson([
        'ok' => true,
        'models' => $modelsOut,
        'conditions' => $condOut,
        'battery_bands' => $batOut,
        'adjustments' => $adjOut,
        'eur_rsd_rate' => function_exists('eurRsdRate') ? eurRsdRate() : 117.0,
    ]);
}

$adjRaw = trim((string)($_GET['adj'] ?? ''));
$adjList = $adjRaw !== '' ? array_values(array_filter(array_map('trim', explode(',', $adjRaw)))) : [];

$result = priceEstimate([
    'model' => $modelParam,
    'storage' => trim((string)($_GET['storage'] ?? '')),
    'condition' => trim((string)($_GET['condition'] ?? 'like')),
    'battery' => trim((string)($_GET['battery'] ?? 'unknown')),
    'adj' => $adjList,
    'locked' => !empty($_GET['locked']),
]);

if (empty($result['ok'])) {
    mobileApiJson([
        'ok' => false,
        'reason' => (string)($result['reason'] ?? 'error'),
        'message' => (string)($result['message'] ?? 'Procena trenutno nije dostupna za ovaj model.'),
    ]);
}

$similarOut = [];
foreach ((array)($result['similar'] ?? []) as $ad) {
    if (is_array($ad)) {
        $similarOut[] = mobileFormatAdCard($ad);
    }
}

$linesOut = [];
foreach ((array)($result['lines'] ?? []) as $ln) {
    $pct = isset($ln['pct']) && $ln['pct'] !== null ? (int)round(((float)$ln['pct']) * 100) : null;
    $linesOut[] = [
        'label' => (string)($ln['label'] ?? ''),
        'value' => $ln['value'] !== null ? (string)$ln['value'] : ($pct !== null ? (($pct > 0 ? '+' : '') . $pct . '%') : ''),
    ];
}

mobileApiJson([
    'ok' => true,
    'model_label' => trim((string)(($result['model']['brand'] ?? '') . ' ' . ($result['model']['name'] ?? ''))),
    'storage' => (string)($result['storage'] ?? ''),
    'mixed_storage' => !empty($result['mixed_storage']),
    'value' => (int)($result['value'] ?? 0),
    'low' => (int)($result['low'] ?? 0),
    'high' => (int)($result['high'] ?? 0),
    'quick_sale' => (int)($result['quick_sale'] ?? 0),
    'count' => (int)($result['count'] ?? 0),
    'confidence' => (string)($result['confidence'] ?? 'srednja'),
    'eur_rsd_rate' => function_exists('eurRsdRate') ? eurRsdRate() : 117.0,
    'lines' => $linesOut,
    'similar' => $similarOut,
]);
