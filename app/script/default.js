// Get the current theme from cookie if it isn't set, get the system theme
const theme = document.cookie.split('; ').find(row => row.startsWith('theme='))?.split('=')[1];
if (theme === 'dark' || (!theme && matchMedia('(prefers-color-scheme: dark)').matches))
    document.documentElement.classList.add('dark');
