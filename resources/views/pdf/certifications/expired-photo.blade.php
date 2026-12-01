{{-- The place of a photo purged because its retention ran out (H43): a grey dashed box the size of a photo, with «Foto vencida» and the date of the purge, so the section shows it did have a photo. Approved on the canvas («H43 · Estados del campo y «Foto vencida»»). --}}
<div style="width: 210px; height: 150px; margin: 0 auto; border: 1px dashed #6b7280; background-color: #f3f4f6; color: #374151; text-align: center;">
    <div style="padding-top: 58px; font-size: 11px; font-weight: bold;">Foto vencida</div>
    <div style="font-size: 8px; margin-top: 3px;">Borrada el {{ $lima($purgedAt)?->format('d/m/Y') }}</div>
</div>
