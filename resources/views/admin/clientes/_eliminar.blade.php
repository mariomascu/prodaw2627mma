{{-- Botón para eliminar un cliente. Recibe $cliente y, si solo debe verse el icono, $icono = true. --}}
<form method="POST" action="{{ route('admin.clientes.destroy', $cliente) }}"
      onsubmit="return confirm(@js(__('¿Eliminar a :nombre? Se borrarán su cuenta y sus bonos, incluidas las sesiones sin usar. Sus citas y pagos se conservan de forma anónima. No se puede deshacer.', ['nombre' => $cliente->name])))">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn-peligro {{ ($icono ?? false) ? 'btn-icono' : '' }}" title="{{ __('Eliminar') }}" aria-label="{{ __('Eliminar') }}: {{ $cliente->name }}">
        <i class="bi bi-trash"></i>@unless($icono ?? false) {{ __('Eliminar') }}@endunless
    </button>
</form>
