@php $__e = $t->estadoEntrega(); $__tarde = $t->atrasada(); @endphp
<span class="es-chip es-chip--{{ $__tarde ? 'tarde' : $__e }}">{{ $__tarde ? ($__e === 'devuelta' ? 'Devuelta · atrasada' : 'Atrasada') : \App\Models\Task::ESTADOS_ENTREGA[$__e] }}</span>
