@props(['tone'=>'neutral'])
<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2 py-1 font-sans text-xs font-medium','bg-emerald-50 text-emerald-800'=>$tone==='success','bg-amber-50 text-amber-900'=>$tone==='warning','bg-red-50 text-red-800'=>$tone==='danger','bg-slate-100 text-slate-700'=>$tone==='neutral']) }}>{{ $slot }}</span>
