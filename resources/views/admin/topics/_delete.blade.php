<form method="POST" action="{{ route('admin.topics.destroy', $topic) }}" data-confirm="¿Eliminar «{{ $topic->name }}»? Esta acción no se puede deshacer.">
    @csrf
    @method('DELETE')
    <button class="btn btn-danger" type="submit">Eliminar</button>
</form>
