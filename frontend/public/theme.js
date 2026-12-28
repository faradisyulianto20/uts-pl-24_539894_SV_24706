// Terapkan tema sebelum paint agar tidak berkedip
(function () {
  var saved = localStorage.getItem('zaskia-theme')
  var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches
  var theme = saved === 'light' || saved === 'dark' ? saved : (prefersDark ? 'dark' : 'light')
  document.documentElement.setAttribute('data-theme', theme)
  if (theme === 'dark') document.documentElement.classList.add('dark')
})()
