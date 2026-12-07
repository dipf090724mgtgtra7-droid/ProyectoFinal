document.addEventListener("DOMContentLoaded", function () {
    const nav = document.querySelector("nav");
    const paginaActual = window.location.pathname.split("/").pop();
    const enlacesMenu = document.querySelectorAll("nav a");

    enlacesMenu.forEach(function (enlace) {
        if (enlace.getAttribute("href") === paginaActual && !enlace.classList.contains("logout")) {
            enlace.classList.add("nav-activo");
            enlace.style.backgroundColor = "#24113d";
            enlace.style.color = "#f5e6b3";
        }
    });

    if (nav) {
        const gruposDiv = nav.querySelectorAll("div");
        const menuContenedor = gruposDiv.length > 0 ? gruposDiv[0] : null;

        if (menuContenedor) {
            menuContenedor.classList.add("menu-links");

            const botonHamburguesa = document.createElement("button");
            botonHamburguesa.type = "button";
            botonHamburguesa.className = "menu-toggle";
            botonHamburguesa.setAttribute("aria-label", "Abrir o cerrar menú");
            botonHamburguesa.innerHTML = "☰ Menú";

            nav.insertBefore(botonHamburguesa, menuContenedor);

            botonHamburguesa.addEventListener("click", function () {
                const estaAbierto = menuContenedor.classList.toggle("abierto");
                botonHamburguesa.innerHTML = estaAbierto ? "✕ Cerrar" : "☰ Menú";
            });
        }

        window.addEventListener("scroll", function () {
            if (window.scrollY > 30) {
                nav.classList.add("nav-scrolled");
            } else {
                nav.classList.remove("nav-scrolled");
            }
        });
    }

    const enlacesEliminar = document.querySelectorAll('a[href*="eliminar="]');
    enlacesEliminar.forEach(function (boton) {
        boton.addEventListener("click", function (e) {
            const confirmar = confirm("¿Estás seguro de que deseas eliminar este registro?");
            if (!confirmar) {
                e.preventDefault();
            }
        });
    });

    const formularios = document.querySelectorAll("form");
    formularios.forEach(function (form) {
        form.addEventListener("submit", function (e) {
            const inputEdad = form.querySelector('input[name="edad"]');
            if (inputEdad) {
                const edad = parseInt(inputEdad.value, 10);
                if (isNaN(edad) || edad < 5 || edad > 120) {
                    alert("Por favor, ingresa una edad válida entre 5 y 120 años.");
                    inputEdad.focus();
                    e.preventDefault();
                    return;
                }
            }

            const inputsHoras = form.querySelectorAll('input[name^="horas["]');
            if (inputsHoras.length > 0) {
                let sumaHoras = 0;
                let horaInvalida = false;

                inputsHoras.forEach(function (input) {
                    const valor = parseFloat(input.value) || 0;
                    if (valor < 0 || valor > 24) {
                        horaInvalida = true;
                    }
                    sumaHoras += valor;
                });

                if (horaInvalida) {
                    alert("Las horas de uso por aplicación deben estar entre 0 y 24.");
                    e.preventDefault();
                    return;
                }

                if (sumaHoras <= 0) {
                    alert("Debes ingresar horas mayores a 0 en al menos una aplicación.");
                    e.preventDefault();
                    return;
                }
            }
        });
    });

    const alertas = document.querySelectorAll('.error, .exito, p[style*="color: red"], p[style*="color: green"]');
    alertas.forEach(function (alerta) {
        alerta.style.transition = "opacity 0.5s ease, transform 0.5s ease";
        setTimeout(function () {
            alerta.style.opacity = "0";
            alerta.style.transform = "translateY(-8px)";
            setTimeout(function () {
                alerta.style.display = "none";
            }, 500);
        }, 4500);
    });

    const elementosAnimados = document.querySelectorAll(".card, .login-box, .box, table, form");
    elementosAnimados.forEach(function (el, index) {
        el.classList.add("anim-item");
        setTimeout(function () {
            el.classList.add("anim-visible");
        }, 90 * index);
    });
});