-- fichas para los 30 mp3 guardados en backend/public/audio.
INSERT INTO public.canciones (id, title, artist, audio_path, theme_slug, emotion_slug, active)
VALUES
    (1, 'Devuélveme a mi chica', 'Hombres G', '/audio/devuelveme_a_mi_chica.mp3', 'pop', 'energia', TRUE),
    (2, 'Como Camarón', 'Estopa', '/audio/como_camaron.mp3', 'pop', 'energia', TRUE),
    (3, '19 días y 500 noches', 'Joaquín Sabina', '/audio/19_dias_y_500_noches.mp3', 'clasicos', 'melancolia', TRUE),
    (4, '20 de abril', 'Celtas Cortos', '/audio/20_de_abril.mp3', 'clasicos', 'nostalgia', TRUE),
    (5, 'Barco a Venus', 'Mecano', '/audio/barco_a_venus.mp3', 'pop', 'energia', TRUE),
    (6, 'Caminando por la vida', 'Melendi', '/audio/caminando_por_la_vida.mp3', 'pop', 'alegria', TRUE),
    (7, 'Entre dos tierras', 'Héroes del Silencio', '/audio/entre_dos_tierras.mp3', 'clasicos', 'energia', TRUE),
    (8, 'La Flaca', 'Jarabe de Palo', '/audio/la_flaca.mp3', 'pop', 'alegria', TRUE),
    (9, 'No dudaría', 'Antonio Flores', '/audio/no_dudaria.mp3', 'clasicos', 'esperanza', TRUE),
    (10, 'Apatrullando la ciudad', 'El Fary', '/audio/apatrullando_la_ciudad.mp3', 'clasicos', 'energia', TRUE),
    (11, 'Campanera', 'Joselito', '/audio/campanera.mp3', 'clasicos', 'nostalgia', TRUE),
    (12, 'Escuela de calor', 'Radio Futura', '/audio/escuela_de_calor.mp3', 'pop', 'energia', TRUE),
    (13, 'La historia de Juan Castillo', 'Los Fabulosos Cadillacs', '/audio/la_historia_de_juan_castillo.mp3', 'clasicos', 'energia', TRUE),
    (14, 'La raja de tu falda', 'Estopa', '/audio/la_raja_de_tu_falda.mp3', 'pop', 'alegria', TRUE),
    (15, 'La vereda de la puerta de atrás', 'Extremoduro', '/audio/la_vereda_de_la_puerta_de_atras.mp3', 'clasicos', 'energia', TRUE),
    (16, 'Mediterráneo', 'Joan Manuel Serrat', '/audio/mediterraneo.mp3', 'clasicos', 'nostalgia', TRUE),
    (17, 'Me olvidé de vivir', 'Julio Iglesias', '/audio/me_olvide_de_vivir.mp3', 'clasicos', 'melancolia', TRUE),
    (18, 'Mi gran noche', 'Raphael', '/audio/mi_gran_noche.mp3', 'clasicos', 'euforia', TRUE),
    (19, 'Por la boca vive el pez', 'Fito & Fitipaldis', '/audio/por_la_boca_vive_el_pez.mp3', 'pop', 'energia', TRUE),
    (20, 'Porque te vas', 'Jeanette', '/audio/porque_te_vas.mp3', 'clasicos', 'nostalgia', TRUE),
    (21, 'Princesas', 'Pereza', '/audio/princesas.mp3', 'pop', 'alegria', TRUE),
    (22, 'Sin ti no soy nada', 'Amaral', '/audio/sin_ti_no_soy_nada.mp3', 'pop', 'tristeza', TRUE),
    (23, 'So payaso', 'Extremoduro', '/audio/so_payaso.mp3', 'clasicos', 'tension', TRUE),
    (24, 'Zapatillas', 'El Canto del Loco', '/audio/zapatillas.mp3', 'pop', 'energia', TRUE),
    (25, 'A quién le importa', 'Thalía', '/audio/a_quien_le_importa.mp3', 'pop', 'euforia', TRUE),
    (26, 'Corazón partío', 'Alejandro Sanz', '/audio/corazon_partio.mp3', 'pop', 'tristeza', TRUE),
    (27, 'Eres', 'Café Tacvba', '/audio/eres.mp3', 'pop', 'ternura', TRUE),
    (28, 'La puerta de Alcalá', 'Ana Belén y Víctor Manuel', '/audio/la_puerta_de_alcala.mp3', 'clasicos', 'nostalgia', TRUE),
    (29, 'Resistiré', 'Dúo Dinámico', '/audio/resistire.mp3', 'clasicos', 'esperanza', TRUE),
    (30, 'Vivir mi vida', 'Marc Anthony', '/audio/vivir_mi_vida.mp3', 'pop', 'alegria', TRUE)
ON CONFLICT (id) DO UPDATE SET
    title = EXCLUDED.title,
    artist = EXCLUDED.artist,
    audio_path = EXCLUDED.audio_path,
    theme_slug = EXCLUDED.theme_slug,
    emotion_slug = EXCLUDED.emotion_slug,
    active = EXCLUDED.active;

SELECT setval(
    pg_get_serial_sequence('public.canciones', 'id'),
    GREATEST((SELECT COALESCE(MAX(id), 1) FROM public.canciones), 1),
    TRUE
);
