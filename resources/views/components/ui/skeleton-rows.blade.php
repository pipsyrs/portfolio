@props(['rows' => 5, 'cols' => 5])
@for ($r = 0; $r < $rows; $r++)
    <tr aria-hidden="true">
        @for ($c = 0; $c < $cols; $c++)
            <td>
                @if ($c === 0)
                    <div class="flex items-center gap-3"><div class="skeleton size-10"></div><div class="flex-1 space-y-2"><div class="skeleton h-3 w-3/4"></div><div class="skeleton h-2.5 w-1/2"></div></div></div>
                @else
                    <div class="skeleton h-3 {{ ['w-16', 'w-24', 'w-20', 'w-12'][$c % 4] }}"></div>
                @endif
            </td>
        @endfor
    </tr>
@endfor
