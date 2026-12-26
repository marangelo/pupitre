@props(['tono' => 'oscuro', 'compacta' => false])
{{--
    Marca del colegio: escudo + logotipo "ACM | Academia Cristiana Maranatha".
    tono="oscuro": sobre fondo azul marino (letras claras). tono="claro": sobre fondo claro (letras carmesí, como en los afiches).
    compacta: solo el escudo.
    El escudo sale de un afiche (baja resolución): reemplazar public/img/escudo.png por el archivo original cuando lo haya.
--}}
<span {{ $attributes->merge(['class' => 'marca marca-'.$tono]) }}>
    <img class="marca-escudo" src="/img/escudo.png" alt="" width="148" height="110">
    @unless ($compacta)
        <span class="marca-texto">
            <span class="marca-sigla">ACM</span>
            <span class="marca-nombre">Academia<br>Cristiana<br>Maranatha</span>
        </span>
    @endunless
    <span class="sr-only">{{ config('acm.colegio') }}</span>
</span>
