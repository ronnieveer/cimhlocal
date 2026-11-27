<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Discharge Summary</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h2 { text-align: center; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #333; padding: 6px; }
        th { background: #eee; }
        .label { font-weight: bold; }
    </style>
</head>
<body>
    <h2>Discharge Summary</h2>
    <table>
        <tr><td class="label">Discharge Summary ID</td><td>{{ $summary->dischargeSummaryID }}</td></tr>
        <tr><td class="label">Patient</td><td>{{ $summary->patient?->firstName }} {{ $summary->patient?->middleName }} {{ $summary->patient?->surname }}</td></tr>
        <tr><td class="label">Admission ID</td><td>{{ $summary->admissionID }}</td></tr>
        <tr><td class="label">Reg No</td><td>{{ $summary->RegNo }}</td></tr>
        <tr><td class="label">Admission Date</td><td>{{ $summary->admdate }}</td></tr>
        <tr><td class="label">Discharge Date</td><td>{{ $summary->dischargeSummaryDate }}</td></tr>
        <tr><td class="label">Patient Age</td><td>{{ $summary->patientAge }}</td></tr>
        <tr><td class="label">Consultant</td><td>{{ $summary->consultantDoctor?->doctorName }}</td></tr>
        <tr><td class="label">Employee</td><td>{{ $summary->employee?->empFirstName }} {{ $summary->employee?->empLastName }}</td></tr>
    </table>

    <h3>Symptoms</h3>
    <p>{{ $summary->symptoms }}</p>

    <h3>Final Diagnosis</h3>
    <p>{{ $summary->finalDiagnosis }}</p>

    <h3>Treatment Given</h3>
    <p>{{ $summary->treatmentGiven }}</p>

    <h3>Response Towards Treatment</h3>
    <p>{{ $summary->responseTowardsTreatment }}</p>

    <h3>Condition at Discharge</h3>
    <p>{{ $summary->conditionAtTimeOfDcharge }}</p>

    <h3>Advice on Discharge</h3>
    <p>{{ $summary->adviceOfDcharge }}</p>

    <h3>Investigation Reports</h3>
    <p>{{ $summary->investigationReports }}</p>

    <h3>Reference</h3>
    <p>{{ $summary->drReference }}</p>
</body>
</html>