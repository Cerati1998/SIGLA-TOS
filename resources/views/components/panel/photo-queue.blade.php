{{-- How many photos of the inspections and checkpoints this phone still has to upload (T147), in every screen. It shows
     only while there are some; a tap tries them now, or tells why they were not saved. It also gives the photo queue the
     user and the token of the session. On the phone it is a thin strip under the bar, whose touch area is taller. --}}
<div {{ $attributes }} x-data data-photo-queue data-user-id="{{ auth()->id() }}" data-token="{{ csrf_token() }}" role="status">
    <button type="button" x-cloak x-show="$store.photoQueue.notice !== ''" x-on:click="$store.photoQueue.touchNotice()"
        x-bind:class="$store.photoQueue.waiting.length > 0 ? 'bg-badge-info text-badge-info-ink' : 'bg-badge-danger text-badge-danger-ink'"
        class="flex items-center gap-2 text-sm font-medium max-md:fixed max-md:inset-x-0 max-md:top-header max-md:h-6 max-md:justify-center max-md:text-xs max-md:after:absolute max-md:after:inset-x-0 max-md:after:-inset-y-2.5 md:min-h-11 md:rounded-control md:px-3">
        <i class="fa-solid" aria-hidden="true" x-bind:class="$store.photoQueue.waiting.length > 0 ? 'fa-cloud-arrow-up' : 'fa-triangle-exclamation'"></i>
        <span x-text="$store.photoQueue.notice"></span>
    </button>
</div>
