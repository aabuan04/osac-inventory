<style>

    .report-page-title {
        color: #172b22;
        font-size: 27px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .report-page-description {
        color: #748279;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .report-summary-card {
        background: #ffffff;
        border: none;
        border-radius: 17px;
        padding: 22px;
        height: 100%;
        min-height: 115px;
    }

    .report-summary-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #748279;
        margin-bottom: 6px;
    }

    .report-summary-value {
        font-size: 26px;
        font-weight: 700;
        color: #172b22;
        line-height: 1.3;
    }

    .report-summary-note {
        font-size: 12px;
        color: #748279;
        margin-top: 5px;
    }

    .report-chart {
        position: relative;
        height: 260px;
        width: 100%;
    }

    .report-chart-large {
        position: relative;
        height: 290px;
        width: 100%;
    }

    .report-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
    }

    .report-toolbar label {
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 5px;
    }

    .report-toolbar .form-control {
        border-radius: 8px;
        font-size: 13px;
    }

    .report-table {
        margin-bottom: 0;
    }

    .report-table th {
        background: #f0f6ef;
        color: #748279;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        vertical-align: middle;
        border: 1px solid #e5ebe5;
        padding: 13px 11px;
    }

    .report-table td {
        font-size: 13px;
        color: #24362b;
        vertical-align: middle;
        border: 1px solid #e5ebe5;
        padding: 12px 11px;
    }

    .report-table tbody tr:hover {
        background: #f8fbf8;
    }

    .report-section-title {
        font-size: 16px;
        font-weight: 700;
        color: #172b22;
        margin-bottom: 4px;
    }

    .report-note {
        color: #748279;
        font-size: 12px;
        margin-top: 12px;
    }

    .report-empty {
        padding: 40px 10px;
        text-align: center;
        color: #748279;
        font-size: 13px;
    }

    .report-link {
        display: inline-block;
        background: #f0f6ef;
        border-radius: 8px;
        padding: 9px 14px;
        color: #28763d;
        font-size: 12px;
        text-decoration: none;
    }

    .report-link:hover {
        background: #e1f0dc;
        color: #185c2b;
        text-decoration: none;
    }

    .report-status {
        padding: 5px 9px;
        border-radius: 6px;
        display: inline-block;
        font-size: 11px;
        white-space: nowrap;
    }

    .report-status-good {
        background: #e1f0dc;
        color: #28763d;
    }

    .report-status-low {
        background: #fff1cf;
        color: #947019;
    }

    .report-status-out {
        background: #fce8e8;
        color: #b72c2c;
    }

    @media (max-width: 767px) {

        .report-page-title {
            font-size: 23px;
        }

        .report-summary-card {
            padding: 16px;
            min-height: 100px;
        }

        .report-summary-value {
            font-size: 22px;
        }

        .report-chart,
        .report-chart-large {
            height: 230px;
        }
    }

    @media print {

        .no-print,
        .report-toolbar {
            display: none !important;
        }

        .report-summary-card {
            border: 1px solid #dddddd;
            box-shadow: none;
        }

        .report-table th,
        .report-table td {
            font-size: 10px;
            padding: 6px;
        }

        .report-table {
            width: 100%;
        }

        .report-chart,
        .report-chart-large {
            height: 200px;
        }
    }

</style>