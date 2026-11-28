<?php

return [
    ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'grid'],
    ['label' => 'সুতা · নিটিং · ডাইং · কাপড়', 'sublabel' => 'Yarn · Knitting · Dyeing · Fabric', 'route' => 'yarns.index', 'active' => ['yarns.*', 'knitting-jobs.*', 'dyeing-jobs.*', 'fabric.*'], 'icon' => 'spool'],
    ['label' => 'কাটিং · সুইং · আয়রন', 'sublabel' => 'Cutting · Sewing · Iron', 'route' => 'cutting.body.index', 'active' => ['cutting.*', 'sewing-jobs.*'], 'icon' => 'scissors'],
    ['label' => 'Packing', 'route' => 'packing-jobs.index', 'active' => 'packing*', 'icon' => 'package'],
    ['label' => 'Cutting Batches', 'sublabel' => 'Track cutting day to packing', 'route' => 'cutting-batches.index', 'active' => 'cutting-batches.*', 'icon' => 'layers'],
    ['label' => 'Staffs', 'route' => 'staffs.index', 'active' => 'staffs.*', 'icon' => 'users'],
    ['label' => 'Expenses', 'route' => 'expenses.index', 'active' => 'expenses.*', 'icon' => 'receipt'],
    ['label' => 'Companies', 'route' => 'companies.index', 'active' => 'companies.*', 'icon' => 'building'],
    ['label' => 'Settings', 'route' => 'settings.edit', 'active' => 'settings.*', 'icon' => 'settings'],
];
