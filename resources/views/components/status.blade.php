@props(['s'])
<x-badge :tone="\App\Support\Ui::statusTone($s)">{{ \App\Support\Fmt::label($s) }}</x-badge>
