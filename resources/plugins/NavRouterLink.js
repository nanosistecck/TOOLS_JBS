const navoffRepeat = {
    inicio: { title: 'Inicio', route: 'index.home', icon: 'home' },
};

const documentos = { title: 'Documentos', route: 'documentos.historico', icon: 'description' };
const modelos = { title: 'Modelos', route: 'documentos.modelos', icon: 'file_copy' };
const administracao = {
    title: 'Administração',
    route: 'admin.usuarios.index',
    icon: 'admin_panel_settings',
    masterOnly: true,
    match: 'admin.*',
};

const NavRouterIndex = [
    navoffRepeat.inicio,
    documentos,
    modelos,
    administracao,
];

// Itens restritos (masterOnly) só aparecem para o usuário master.
const navIndexFor = (isMaster = false) =>
    NavRouterIndex.filter((item) => !item.masterOnly || isMaster);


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

export { NavRouterIndex, NavRouterSubPage, NavRouterPlayer, navIndexFor };
