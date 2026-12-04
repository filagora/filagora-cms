<div class="space-y-3">
    <p class="text-sm text-gray-600">
        Snapshot for version <strong>{{ $version->version_number }}</strong>
        @if($version->created_at)
            from {{ $version->created_at->toDayDateTimeString() }}
        @endif
    </p>

    <pre class="max-h-[70vh] overflow-auto rounded-lg border border-gray-200 p-3 text-xs leading-5 dark:border-white/10" style="background-color: rgba(127, 127, 127, 0.12); color: inherit;">{{ json_encode($version->snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
</div>
