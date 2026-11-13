{{--
    Ikon Lucide sebagai SVG inline (paket mallardduck/blade-lucide-icons yang sudah terpasang).
    Dekoratif secara bawaan (aria-hidden). Untuk ikon bermakna, beri label pada tombol/induknya.
--}}
@props(['name'])
{{ svg('lucide-'.$name, $attributes->get('class', ''), $attributes->except('class')->merge(['aria-hidden' => 'true'])->getAttributes()) }}
