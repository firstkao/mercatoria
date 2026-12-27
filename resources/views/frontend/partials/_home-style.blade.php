<style>
        /* Homepage — lebar disamakan dengan katalog (min 1300px) */
        .hp, .hp *, .hp *::before, .hp *::after { box-sizing: border-box; }
        .hp {
            position: relative;
            left: 50%;
            transform: translateX(-50%);
            width: min(1300px, calc(100vw - 48px));
            margin: 32px 0 28px;
            color: #26222f;
            font-family: 'Roboto', system-ui, sans-serif;
        }
        .hp a { color: inherit; text-decoration: none; }
        .hp img { display: block; max-width: 100%; }

        /* Hero 1140×650 */
        .hp-hero { padding-top: 10px; }
        .hp-hero-box { position: relative; overflow: hidden; }
        .hp-hero-track { position: relative; aspect-ratio: 16 / 9; background: #26222F; }
        /* Kosong: belum ada slide, jadi frame mengikuti rasio gambar placeholder. */
        .hp-hero-track--empty { aspect-ratio: 3 / 1; }
        .hp-slide { position: absolute; inset: 0; display: none; }
        .hp-slide.is-on { display: block; }
        .hp-slide img { width: 100%; height: 100%; object-fit: cover; }
        .hp-arrow { position: absolute; top: 50%; transform: translateY(-50%); background: none; border: 0; padding: 11px; cursor: pointer; color: rgba(255,255,255,.6); line-height: 0; }
        .hp-arrow:hover { color: #fff; }
        .hp-arrow.prev { left: 7px; } .hp-arrow.next { right: 7px; }
        .hp-dots { position: absolute; left: 50%; bottom: 5px; transform: translateX(-50%); display: flex; }
        .hp-dots button { position: relative; width: 24px; height: 24px; margin: 0 -6px; padding: 0; border: 0; cursor: pointer; background: none; border-radius: 50%; }
        .hp-dots button::after { content: ""; position: absolute; left: 50%; top: 50%; width: 6px; height: 6px; transform: translate(-50%, -50%); border-radius: 50%; background: rgba(255,255,255,.45); }
        .hp-dots button.is-on::after { background: #fff; }
        .hp-line { height: 1px; margin-top: 35px; background: #26222f; }

        /* Judul */
        .hp-h2 { margin: 52px 0 0; text-align: center; font-size: 50px; line-height: 60px; font-weight: 700; color: #26222f; }
        .hp-sub { margin: 23px 0 0; text-align: center; font-size: 15px; line-height: 22px; font-weight: 700; color: #5c5866; }

        /* Grid game: 6 kolom × 173px */
        .hp-games { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); column-gap: 20px; row-gap: 20px; margin-top: 27px; }
        .hp-game { display: block; }
        .hp-game-img { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: linear-gradient(160deg, #E8E8EC 0%, #C9C9D1 100%); }
        .hp-game-img > img { width: 100%; height: 100%; object-fit: cover; }
        .hp-game-ph { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; padding-bottom: 36px; font-size: 64px; line-height: 1; font-weight: 700; color: #6F7885; user-select: none; }
        .hp-game-label { position: absolute; left: 50%; bottom: 10px; width: 84%; transform: translateX(-50%); padding: 7px 4px; text-align: center; background: rgba(255,255,255,.9); }
        .hp-game-label h3 { margin: 0; font-size: 13px; line-height: 22px; font-weight: 700; text-transform: uppercase; color: #26222F; }

        /* Merch baru: 7 kolom × 146px */
        .hp-merch-h { margin: 66px 0 0; text-align: center; font-size: 32px; line-height: 38px; font-weight: 700; color: #26222f; }
        .hp-merch { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); column-gap: 20px; row-gap: 50px; margin-top: 23px; padding-bottom: 58px; }
        .hp-card { display: block; }
        .hp-card-img { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: #fff; }
        .hp-card-img > img { width: 100%; height: 100%; object-fit: cover; }
        .hp-name { margin: 10px 0 0; font-size: 14px; line-height: 21px; font-weight: 500; color: #26222f; }
        .hp-price { margin: 8px 0 0; font-size: 14px; line-height: 21px; font-weight: 500; color: #0C6FA6; }
        .hp-price s { color: rgba(38,34,47,.4); }
        .hp-price i { font-style: normal; color: rgba(38,34,47,.4); }
        .hp-empty { grid-column: 1 / -1; text-align: center; font-size: 14px; color: rgba(38,34,47,.68); }

        /* Ribbon LIMITED / PRESALE */
        .hp-flag { position: absolute; top: 0; left: 0; z-index: 9; height: 21px; padding: 0 15px 0 9px; font-size: 15px; line-height: 21px; font-weight: 500; text-transform: uppercase; color: #fff;
                   clip-path: polygon(0 0, 100% 0, calc(100% - 9px) 100%, 0 100%); }
        .hp-flag.is-limited { background: #9E2B25; }
        .hp-flag.is-last-stock { background: #FEF3C7; color: #92400E; }
        .hp-flag.is-presale { background: #0C6FA6; }

        @media (max-width: 1100px) { .hp-merch { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
        @media (max-width: 900px)  { .hp-games { grid-template-columns: repeat(3, minmax(0, 1fr)); } .hp-merch { grid-template-columns: repeat(3, minmax(0, 1fr)); } .hp-h2 { font-size: 36px; line-height: 44px; } }

        /* Ponsel: tata letak sendiri, bukan versi desktop yang dipersempit.
           Gutter 24px per sisi memakan 48px dari 390px layar, dan grid 6 kolom
           menyisakan tile 50px sehingga judul game tak terbaca. Di sini gutter
           dirapatkan ke 16px, grid game jadi 3 kolom, merch 2 kolom. */
        @media (max-width: 640px) {
            .hp { width: calc(100vw - 32px); margin: 12px 0 20px; }

            .hp-hero { padding-top: 0; }
            /* 16:9 = rasio banner yang diminta panel admin ("dipotong otomatis"
               berlaku untuk `cover` pada gambar asli), jadi tidak ada yang
               terpotong di ponsel. */
            .hp-hero-track { aspect-ratio: 16 / 9; }
            .hp-arrow { padding: 8px; } /* 36px tetap di atas tap target minimum karena tombolnya di tepi */
            .hp-dots button { width: 32px; height: 32px; margin: 0 -8px; }
            .hp-dots { bottom: 2px; }
            .hp-line { margin-top: 18px; }

            .hp-h2 { font-size: 24px; line-height: 30px; margin-top: 24px; }
            .hp-sub { font-size: 13px; line-height: 19px; margin-top: 10px; }

            .hp-games { grid-template-columns: repeat(3, minmax(0, 1fr)); column-gap: 8px; row-gap: 8px; margin-top: 18px; }
            .hp-game-label { bottom: 0; width: 100%; padding: 5px 3px; }
            .hp-game-label h3 { font-size: 10px; line-height: 14px; letter-spacing: .01em; }
            .hp-game-ph { font-size: 36px; padding-bottom: 24px; }

            .hp-merch-h { font-size: 20px; line-height: 26px; margin-top: 32px; }
            .hp-merch { grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 10px; row-gap: 24px; margin-top: 14px; padding-bottom: 28px; }
            .hp-name { margin-top: 8px; font-size: 13px; line-height: 18px; }
            .hp-price { margin-top: 3px; font-size: 13px; line-height: 18px; }
            .hp-flag { height: 18px; padding: 0 11px 0 6px; font-size: 11px; line-height: 18px; }
        }
    /* Fokus keyboard: cincin ink untuk semua kontrol di home — dunia ac-/au-
       sudah punya pola ini, home dulunya mengandalkan ring default browser. */
    button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible,
    summary:focus-visible, [tabindex]:focus-visible { outline: 2px solid #26222f; outline-offset: 2px; }
    </style>
