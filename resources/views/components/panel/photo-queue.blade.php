{{-- How many photos of the inspections and checkpoints this phone still has to upload (T147), in every screen. It shows
     only while there are some; a tap tries them now, or tells why they were not saved. It also gives the photo queue the
     user and the token of the session. --}}
<div {{ $attributes }} x-data data-photo-queue data-user-id="{{ auth()->id() }}" data-token="{{ csrf_token() }}" role="status">
    <button type="button" x-cloak x-show="$store.photoQueue.notice !== ''" x-on:click="$store.photoQueue.touchNotice()"
        x-bind:class="$store.photoQueue.waiting.length > 0 ? 'bg-badge-info text-badge-info-ink' : 'bg-badge-danger text-badge-danger-ink'"
        class="flex min-h-11 items-center gap-2 rounded-control px-3 text-left text-xs leading-tight font-medium md:text-sm">
        <i class="fa-solid" aria-hidden="true" x-bind:class="$store.photoQueue.waiting.length > 0 ? 'fa-cloud-arrow-up' : 'fa-triangle-exclamation'"></i>
        <span x-text="$store.photoQueue.notice"></span>
    </button>
</div>
