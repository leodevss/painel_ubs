<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Senha {{ $ticket->code }}</title>
<style>
    @page { size: 80mm auto; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; }
    .t { width: 72mm; margin: 0 auto; padding: 6mm 0; text-align: center; }
    .u { font-size: 14px; font-weight: bold; }
    .m { font-size: 11px; }
    .q { margin-top: 4mm; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; }
    .c { font-size: 64px; font-weight: 900; line-height: 1; margin: 2mm 0; }
    .p { display: inline-block; border: 2px solid #000; padding: 1mm 3mm; font-size: 12px; font-weight: bold; }
    hr { border: 0; border-top: 1px dashed #000; margin: 4mm 0; }
    .no-print { margin: 16px; text-align: center; }
    @media print { .no-print { display: none; } }
</style>
</head>
<body onload="window.print()">
<div class="t">
    <div class="u">{{ $ticket->unit->name }}</div>
    <div class="m">{{ $ticket->unit->tenant->name }}</div>
    <div class="q">{{ $ticket->queue->name }}</div>
    <div class="c">{{ $ticket->code }}</div>
    @if ($ticket->priority_rank > 0) <div class="p">PREFERENCIAL</div> @endif
    <hr>
    <div class="m">{{ $ticket->enqueued_at->format('d/m/Y H:i') }}</div>
    <div class="m">{{ $ahead === 0 ? 'Você é o próximo da fila.' : "Pessoas na sua frente: {$ahead}" }}</div>
    <div class="m" style="margin-top:3mm">Acompanhe a chamada na TV.</div>
</div>
<div class="no-print"><button onclick="window.print()">Imprimir de novo</button> <button onclick="window.close()">Fechar</button></div>
</body>
</html>
