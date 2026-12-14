<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Generate Laporan Laba Rugi (V2)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg bg-primary navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-semibold"
                href="{{ url('/') }}">{{ config('app.name', 'PDF Generator (Open API)') }}</a>
        </div>
    </nav>

    <main class="container py-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-3">Generate Laporan Laba Rugi (V2)</h1>
                <p class="text-secondary mb-4">
                    Data diambil langsung dari database company. Periode laporan = bulan dari tanggal akhir, dibandingkan
                    dengan bulan sebelumnya.
                </p>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('reports.ascends.laporan-laba-rugi-2.pdf') }}" class="row g-3">
                    @csrf

                    <div class="col-md-3">
                        <label class="form-label" for="company">Company</label>
                        <select class="form-select" id="company" name="company" required>
                            @foreach (['gsu' => 'GSU', 'ru' => 'RU', 'uc' => 'UC'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('company', 'gsu') === $value)>
                                    {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="start_date">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                            value="{{ old('start_date', $defaultStart) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="end_date">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                            value="{{ old('end_date', $defaultEnd) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="printed_by">Dicetak oleh (opsional)</label>
                        <input type="text" class="form-control" id="printed_by" name="printed_by"
                            value="{{ old('printed_by') }}" placeholder="Nama">
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Generate PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>

</html>
