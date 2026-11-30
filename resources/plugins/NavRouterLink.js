const navoffRepeat = {
    inicio: { title: 'Inicio', route: 'index.home', icon: 'home' },
};

const documentos = { title: 'Documentos', route: 'documentos.historico', icon: 'description' };

const NavRouterIndex = [
    navoffRepeat.inicio,
    documentos,
];


const NavRouterSubPage = [
    { title: 'Perfil', route: 'profile.edit', icon: 'person' },
    { title: 'Configurações', route: 'settings.index', icon: 'manufacturing' },
    { title: 'Favoritos', route: 'settings.favorites', icon: 'hotel_class' },
    documentos,
];

const NavRouterPlayer = [
    navoffRepeat.inicio,
    { title: 'Player', route: 'player.index', icon: 'playlist_play' },
    { title: 'Buscar', route: 'player.search', icon: 'search' },
    { title: 'Biblioteca', route: 'library.index', icon: 'library_music' },
];

export { NavRouterIndex, NavRouterSubPage, NavRouterPlayer };
