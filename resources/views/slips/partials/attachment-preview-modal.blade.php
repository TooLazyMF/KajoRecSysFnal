@php
    $attachmentName = $attachment['original_name'] ?? 'Attachment';
    $attachmentUrl = route('slips.submissions.attachment', [$submission, $index]);
    $attachmentDownloadUrl = route('slips.submissions.attachment', [
        'slipSubmission' => $submission,
        'attachment' => $index,
        'download' => 1,
    ]);
    $attachmentMime = $attachment['mime_type'] ?? '';
    $canPreviewAttachment = str_starts_with($attachmentMime, 'image/')
        || in_array($attachmentMime, ['application/pdf', 'text/plain', 'text/csv'], true);
    $attachmentDialogId = 'attachment-preview-'.$submission->id.'-'.$index;
@endphp
<button
    type="button"
    onclick="document.getElementById('{{ $attachmentDialogId }}').showModal()"
    class="shrink-0 rounded-lg font-semibold text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:text-emerald-300"
>
    Open attachment
</button>
<dialog id="{{ $attachmentDialogId }}" class="h-[90vh] w-[min(72rem,calc(100%-2rem))] max-w-none rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-black/60 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
    <header class="flex items-center justify-between gap-4 border-b border-zinc-200 p-4 dark:border-zinc-700">
        <h2 class="truncate text-base font-semibold sm:text-lg">{{ $attachmentName }}</h2>
        <div class="flex shrink-0 items-center gap-3">
            <a href="{{ $attachmentDownloadUrl }}" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Download</a>
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg px-3 py-1 text-2xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="Close attachment preview">&times;</button>
        </div>
    </header>
    @if ($canPreviewAttachment)
        <iframe src="{{ $attachmentUrl }}" title="Attachment preview: {{ $attachmentName }}" class="h-[calc(90vh-4rem)] w-full border-0 bg-white dark:bg-zinc-950"></iframe>
    @else
        <div class="flex h-[calc(90vh-4rem)] flex-col items-center justify-center gap-3 p-6 text-center">
            <p class="font-semibold">Preview is not available for this file type.</p>
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Download the attachment to open it in a compatible app.</p>
        </div>
    @endif
</dialog>
