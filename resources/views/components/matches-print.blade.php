<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tippzettel</title>
    <style>
        :root { --red: #d20515; --line: #d1d5db; }
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; padding: 16px; font-family: system-ui, sans-serif; color: #111827; background: #f3f4f6; }
        main { max-width: 190mm; margin: 0 auto; }

        .toolbar { display: flex; justify-content: space-between; margin-bottom: 16px; }
        .toolbar a, .toolbar button { padding: 8px 18px; border-radius: 8px; border: 1px solid var(--line); background: #fff; color: #374151; font: 600 14px system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar button { background: var(--red); border-color: var(--red); color: #fff; }

        section { break-inside: avoid; background: #fff; border: 1px solid var(--line); border-radius: 4mm; overflow: hidden; margin-bottom: 8mm; }
        header { display: flex; align-items: center; gap: 4mm; padding: 3mm 5mm; border-bottom: 1mm solid var(--red); }
        header img { height: 9mm; }
        h2 { margin: 0; font-size: 17pt; }
        small { display: block; color: #6b7280; font-size: 8pt; }
        .name { margin-left: auto; width: 65mm; border-bottom: 1px solid #111827; font-size: 10pt; padding-bottom: 1mm; }

        .match { display: grid; grid-template-columns: 1fr 34mm 1fr; align-items: center; height: 10mm; padding: 0 5mm; font-size: 11pt; font-weight: 600; }
        .match:nth-child(even) { background: #f9fafb; }
        .team { display: flex; align-items: center; gap: 3mm; }
        .home { justify-content: flex-end; }
        .team img { width: 6mm; height: 6mm; object-fit: contain; }
        .tip { display: flex; justify-content: center; align-items: center; gap: 2mm; color: var(--red); }
        .box { width: 11mm; height: 8mm; border: 1.5px solid #6b7280; border-radius: 1.5mm; background: #fff; }

        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
<main>
    <div class="toolbar">
        <a href="{{ url('/matches') }}">← Zurück</a>
        <button type="button" onclick="window.print()">Drucken</button>
    </div>

    @foreach ($matchdays as $number => $fixtures)
        @php $season = $fixtures->first()->season; @endphp

        <section>
            <header>
                <img src="{{ asset('images/Bundesliga-logo.png') }}" alt="Bundesliga">
                <div>
                    <h2>{{ $number }}. Spieltag</h2>
                    <small>Saison {{ $season }}/{{ substr($season + 1, -2) }}</small>
                </div>
                <div class="name">Name:</div>
            </header>

            @foreach ($fixtures as $fixture)
                <div class="match">
                    <div class="team home">
                        {{ $fixture->homeTeam?->short_name ?? $fixture->homeTeam?->name }}
                        @if ($fixture->homeTeam?->crest)
                            <img src="{{ $fixture->homeTeam->crest }}" alt="">
                        @endif
                    </div>

                    <div class="tip"><span class="box"></span><b>:</b><span class="box"></span></div>

                    <div class="team">
                        @if ($fixture->awayTeam?->crest)
                            <img src="{{ $fixture->awayTeam->crest }}" alt="">
                        @endif
                        {{ $fixture->awayTeam?->short_name ?? $fixture->awayTeam?->name }}
                    </div>
                </div>
            @endforeach
        </section>
    @endforeach
</main>
</body>
</html>