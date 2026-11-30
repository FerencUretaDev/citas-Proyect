"use strict";
// No modificar automáticamente valores antiguos al abrir una ficha.
// Al editar, solo conservar dígitos ASCII; HTML y PHP validan la longitud y el prefijo.
document.querySelectorAll('input[name="telefono"][type="tel"]').forEach(function (campo) {
    campo.addEventListener("input", function () {
        const limpio = campo.value.replace(/[^0-9]/g, "").slice(0, 9);
        if (campo.value !== limpio) campo.value = limpio;
    });
});
