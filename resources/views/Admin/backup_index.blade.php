@extends('layouts.admin_master')
@section('content')
@php $last = $files[0] ?? null; @endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-database mr-1"></i> Backup</div>
    <div class="card-body">
        @include('Admin.partials.messages')

        <p>A backup is a <b>safety copy of all your records</b> (sales, stock, credit, payments). If the computer breaks or a file is lost, the records can be brought back from it.</p>
        <ul>
            <li>The system makes a backup <b>by itself every day</b>.</li>
            <li><b>Once a week:</b> click <b>Download Backup</b>, then copy the file to a flash drive or another computer.</li>
            <li><b>You do not need to open the file.</b> Just keep it in a safe place.</li>
            <li>If something goes wrong with the system, give the file to the person who maintains the system so the records can be brought back.</li>
        </ul>

        <div class="d-flex align-items-center flex-wrap mb-4">
            <form method="POST" action="{{ route('backup.now') }}" class="mr-3">
                @csrf
                <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-download mr-1"></i> Download Backup</button>
            </form>
            <div class="text-muted">
                @if ($last)
                    Last backup: <b>{{ date('M d, Y h:i A', $last['time']) }}</b>
                @else
                    No backup yet.
                @endif
            </div>
        </div>

        <h6>Recent backups</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="thead-light"><tr><th>Date and time</th><th>Made by</th><th class="text-right">Size</th><th></th></tr></thead>
                <tbody>
                    @forelse (array_slice($files, 0, 10) as $f)
                        <tr>
                            <td>{{ date('M d, Y h:i A', $f['time']) }}</td>
                            <td>{{ $f['kind'] == 'Automatic' ? 'The system (daily)' : 'A person (Download Backup)' }}</td>
                            <td class="text-right">{{ number_format($f['size'] / 1024, 0) }} KB</td>
                            <td class="text-right"><a href="{{ route('backup.file', $f['name']) }}" class="btn btn-sm btn-info">Download</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No backups yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <details class="small text-muted mt-3">
            <summary>For the person who maintains the system</summary>
            <div class="mt-2">
                Backups are kept in <code>{{ $dir }}</code> (the last 30 daily ones). Each .zip contains <code>database.sqlite</code>, a copy of
                <code>{{ $database }}</code>. To restore: stop the system, keep a copy of the current database file, replace it with the file
                from the zip, and start the system again.
            </div>
        </details>
    </div>
</div>
@endsection
