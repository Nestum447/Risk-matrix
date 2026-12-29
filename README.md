# Matriz de Riesgos y Control Interno (Mapa de Calor 5x5)

Aplicación web visual diseñada para la **gestión de riesgos operativos, auditoría interna y evaluación de controles mitigantes** mediante un **Mapa de Calor interactivo 5×5 (Probabilidad vs. Impacto)**.

---

## 🎯 Propósito del Proyecto (Caso de Uso)

En áreas de **Auditoría Interna, Operaciones, Finanzas y Cadena de Suministro**, los mapas de calor de riesgos permiten priorizar recursos de control sobre los eventos con mayor exposición. Esta herramienta automatiza:

* **Visualización inmediata en Matriz 5×5:** Ubica cada riesgo en su cuadrante exacto según su Probabilidad (1-5) e Impacto (1-5), mostrando la concentración de eventos por nivel de severidad.
* **Filtrado interactivo por cuadrante:** Al hacer clic en cualquier celda del mapa de calor o en las tarjetas superiores, la tabla de detalle filtra los riesgos y controles correspondientes.
* **Ingesta y exportación ejecutiva:** Permite cargar matrices desde archivos `.csv`, registrar nuevos hallazgos manualmente y exportar la matriz evaluada con sus puntajes y niveles calculados.

---

## 🛠️ Stack Tecnológico y Arquitectura

* **Backend:** PHP 8.2 con PDO y consultas preparadas (prevención de inyección SQL).
* **Base de Datos:** SQLite embebido con inicialización automática y escenarios reales de riesgos operativos y financieros precargados.
* **Frontend:** HTML5 y CSS3 responsivo con cuadrícula Heatmap 5×5 nativa (sin dependencias externas pesadas).
* **Despliegue:** Contenedor Docker (`php:8.2-apache`) listo para despliegue continuo en **Render**.

---

## 📊 Escala de Evaluación (Scoring)

El puntaje inherente se calcula como $\text{Score} = \text{Probabilidad} \times \text{Impacto}$ (rango de 1 a 25):

* **Crítico (15 - 25):** Requiere plan de acción inmediato y monitoreo continuo de la dirección.
* **Alto (10 - 14):** Requiere refuerzo de controles preventivos y seguimiento mensual.
* **Moderado (5 - 9):** Controlado mediante procedimientos estándar y revisión periódica.
* **Bajo (1 - 4):** Riesgo aceptable bajo supervisión rutinaria.

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile           # Configuración Apache + PHP 8.2 + extensión SQLite
├── index.php            # Mapa de calor interactivo 5x5, KPIs y tabla filtrable de controles
├── acciones.php         # Importación CSV, altas manuales, reinicio y exportación de reporte
├── db.php               # Conexión PDO SQLite y precarga de riesgos operativos de ejemplo
├── ejemplo_riesgos.csv  # Archivo CSV de prueba listo para importar
└── README.md            # Documentación técnica y funcional
```

---

## 🚀 Ejecución Local

### Con Docker
```bash
docker build -t risk-heatmap .
docker run -p 8080:80 risk-heatmap
```
Abrir en el navegador: `http://localhost:8080`

### Con PHP local
```bash
php -S localhost:8000
```
