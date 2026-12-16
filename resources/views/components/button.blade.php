@props(['variant'=>'primary','small'=>false])
<button {{ $attributes->merge(['type'=>'button'])->class(['ui-button','compact'=>$small, 'bg-navy text-white hover:bg-blue-900'=>$variant==='primary','bg-white border border-gray-300 hover:bg-gray-50'=>$variant==='secondary','bg-red-700 text-white hover:bg-red-800'=>$variant==='danger','hover:bg-gray-50'=>$variant==='ghost']) }}>{{ $slot }}</button>
