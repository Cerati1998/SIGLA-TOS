{{ $worker->identity->description }} @can(\App\Enums\Permission::WorkersViewDocuments->value){{ $worker->document_number }}@else••••••@endcan
