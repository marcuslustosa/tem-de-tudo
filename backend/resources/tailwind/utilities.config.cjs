// Gera public/css/tdt-utilities.css so com as classes usadas pelas paginas (o app nao carrega o Tailwind).
module.exports = {
  content: ['./public/*.html', './public/js/stitch-app.js'],
  corePlugins: { preflight: false },
};
