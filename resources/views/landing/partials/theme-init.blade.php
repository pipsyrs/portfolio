{{-- Theme before first paint: dark unless the visitor chose light. Also flags JS for progressive enhancements. --}}
<script>(function(d){var t;try{t=localStorage.getItem('landing-theme')}catch(e){}d.classList.add('js');if(t==='light'){d.classList.remove('dark');d.querySelector('meta[name=theme-color]').content='#f6f7fb'}})(document.documentElement)</script>
