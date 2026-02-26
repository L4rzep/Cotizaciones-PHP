// theme.js
// Script para gestionar el Modo Claro y Oscuro nativo de Bootstrap 5

/*
 ¿Por qué usamos localStorage?
 localStorage nos permite guardar pequeñas piezas de información (como 'light' o 'dark') en
 el navegador del usuario de forma persistente. Así, cuando el usuario navegue a otra página 
 (ej: de index.php a buscar.php) o recargue la web, su preferencia de tema seguirá intacta.
 Esto evita reiniciar la experiencia y mejora la retención visual.
*/

// Función autoejecutable para aplicar el tema instantáneamente al cargar el script en el <head>
// Esto previene el clásico "parpadeo blanco" (Flash of Unstyled Content - FOUC) antes del render.
(function() {
    // 1. Leemos la preferencia guardada por el usuario
    const savedTheme = localStorage.getItem('app-theme');
    
    // 2. Si no hay nada guardado, leemos la preferencia del sistema operativo (prefers-color-scheme)
    if (savedTheme) {
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    } else {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.setAttribute('data-bs-theme', prefersDark ? 'dark' : 'light');
    }
})();

// Función auxiliar para escuchar clicks sobre el botón cuando el DOM se conecte
document.addEventListener('DOMContentLoaded', () => {
    const btnTheme = document.getElementById('theme-toggle');
    if (!btnTheme) return; // Si no hay botón en la página, no hacemos nada

    btnTheme.addEventListener('click', () => {
        // Leer el tema actual del atributo en la etiqueta <html>
        const currentTheme = document.documentElement.getAttribute('data-bs-theme');
        // Alternar el tema ('light' a 'dark' o viceversa)
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        // Aplicar visualmente
        document.documentElement.setAttribute('data-bs-theme', newTheme);
        // Guardar la elección permanentemente
        localStorage.setItem('app-theme', newTheme);
        
        // Opcional: Cambiar iconografía del botón
        actualizarIcono(btnTheme, newTheme);
    });
    
    // Asegurar que el icono inicial cuadre con el tema real
    actualizarIcono(btnTheme, document.documentElement.getAttribute('data-bs-theme'));
});

// Cambia el ícono del botón para que haga sentido
function actualizarIcono(btn, theme) {
    if (theme === 'dark') {
        btn.innerHTML = '☀️ Claro';
        btn.classList.replace('btn-outline-dark', 'btn-outline-light'); // En navbars oscuras suele convenir light
    } else {
        btn.innerHTML = '🌙 Oscuro';
        // Esto depende del entorno. Bootstrap ajusta colores, pero aquí empujamos visual
    }
}
