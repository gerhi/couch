<?php
// ELIZA rules – Finnish. Written in the style of Weizenbaum's DOCTOR script (1966).
// Finnish inflection is rich; like the original ELIZA, these rules work on surface forms only.
// See src/ElizaScript.php for the syntax.
return [
    'initial' => 'Hei. Kerro minulle, mikä sinua vaivaa.',
    'final' => 'Näkemiin. Kiitos keskustelusta.',
    'quit' => ['heippa', 'näkemiin', 'bye'],
    'split' => ['mutta'],
    'stopwords' => ['minä', 'mä', 'en', 'ja', 'on', 'olen', 'ei', 'että', 'se', 'mun', 'minun', 'minua', 'kanssa',
        'mutta', 'ole', 'miksi', 'mitä', 'tunnen', 'haluan', 'koska', 'sinä', 'olet', 'oon', 'tosi', 'vähän', 'kun',
        'jos', 'moi', 'hei', 'moikka', 'terve', 'kiitos', 'myös', 'aina', 'joo', 'kyllä', 'voi', 'nyt'],

    'pre' => [
        'mä' => 'minä', 'mää' => 'minä', 'mun' => 'minun', 'mua' => 'minua', 'mulle' => 'minulle',
        'mulla' => 'minulla', 'musta' => 'minusta', 'sä' => 'sinä', 'sun' => 'sinun', 'sua' => 'sinua',
        'oon' => 'olen', 'joo' => 'kyllä', 'moikka' => 'moi', 'terve' => 'moi', 'hei' => 'moi',
        'tietokone' => 'kone', 'tietokoneet' => 'kone', 'koneet' => 'kone', 'robotti' => 'kone',
        'tekoäly' => 'kone', 'chatbot' => 'kone', 'botti' => 'kone',
        'stressaa' => 'stressi', 'stressaantunut' => 'stressi', 'ahdistaa' => 'stressi', 'ahdistunut' => 'stressi',
        'tentti' => 'koe', 'tentit' => 'koe', 'tentteihin' => 'koe', 'tenttiin' => 'koe', 'kokeet' => 'koe',
        'kokeeseen' => 'koe', 'unet' => 'uni', 'unta' => 'uni', 'unia' => 'uni',
        'sama' => 'samanlainen', 'samanlaista' => 'samanlainen',
    ],

    'post' => [
        'minä' => 'sinä', 'minun' => 'sinun', 'minua' => 'sinua', 'minulle' => 'sinulle', 'minulla' => 'sinulla',
        'minusta' => 'sinusta', 'minuun' => 'sinuun', 'minut' => 'sinut', 'olen' => 'olet', 'olin' => 'olit',
        'olisin' => 'olisit', 'en' => 'et', 'voin' => 'voit', 'voisin' => 'voisit', 'haluan' => 'haluat',
        'haluaisin' => 'haluaisit', 'tarvitsen' => 'tarvitset', 'tunnen' => 'tunnet', 'pelkään' => 'pelkäät',
        'ajattelen' => 'ajattelet', 'muistan' => 'muistat', 'itseni' => 'itsesi', 'itseäni' => 'itseäsi',
        'sinä' => 'minä', 'sinun' => 'minun', 'sinua' => 'minua', 'sinulle' => 'minulle', 'sinulla' => 'minulla',
        'olet' => 'olen', 'et' => 'en', 'voit' => 'voin',
    ],

    // Possessive suffix: äitini (my mother) -> äitisi (your mother).
    'post_regex' => [
        '~\b(\p{L}{3,})ni\b~u' => '$1si',
    ],

    'synon' => [
        'tunne' => ['tunnen', 'ajattelen', 'uskon', 'toivon'],
        'halu' => ['haluan', 'tarvitsen', 'toivoisin', 'haluaisin'],
        'surullinen' => ['onneton', 'masentunut', 'yksinäinen', 'väsynyt', 'alakuloinen', 'sairas', 'tyhjä',
            'allapäin', 'uupunut', 'surullinen'],
        'iloinen' => ['onnellinen', 'tyytyväinen', 'paremmin', 'hyvä', 'hyvin'],
        'kaikki' => ['kukaan', 'jokainen', 'kaikki'],
    ],

    'keys' => [
        ['xnone', 0, [
            ['*', [
                'Jatka, ole hyvä.',
                'En ole varma, ymmärränkö sinua täysin.',
                'Mitä se sinulle merkitsee?',
                'Onko sinusta vaikea puhua tällaisista asioista?',
                'Mielenkiintoista. Jatka vain.',
                'Kerro siitä lisää.',
                'Vaivaako sinua puhua tästä?',
            ]],
        ]],
        ['anteeksi', 0, [
            ['*', [
                'Älä pyydä anteeksi.',
                'Anteeksipyyntöjä ei tarvita.',
                'Mitä tunnet, kun pyydät anteeksi?',
            ]],
        ]],
        ['muistan', 5, [
            ['*', [
                'Ajatteletko sitä usein?',
                'Miksi muistat sen juuri nyt?',
                'Mitä muuta siitä tulee mieleen?',
            ]],
        ]],
        ['muistatko', 5, [
            ['*', [
                'Luulitko, että unohtaisin sen?',
                'Miksi minun pitäisi muistaa se nyt?',
            ]],
        ]],
        ['jos', 3, [
            ['* jos *', [
                'Pidätkö todennäköisenä, että (2)?',
                'Toivotko, että (2)?',
                'Mitä tiedät siitä?',
                'Todellako, jos (2)?',
            ]],
        ]],
        ['uni', 3, [
            ['*', [
                'Mitä tuo uni sinulle kertoo?',
                'Näetkö usein unia?',
                'Keitä unissasi esiintyy?',
                'Luuletko, että unet liittyvät ongelmaasi?',
            ]],
        ]],
        ['ehkä', 0, [
            ['*', [
                'Et kuulosta kovin varmalta.',
                'Miksi epäröit?',
                'Etkö voisi olla varmempi?',
            ]],
        ]],
        ['nimi*', 15, [
            ['*', [
                'Nimet eivät kiinnosta minua.',
                'Nimillä ei ole minulle väliä. Jatka, ole hyvä.',
            ]],
        ]],
        ['kone', 50, [
            ['*', [
                'Huolestuttavatko tietokoneet sinua?',
                'Miksi mainitset tietokoneet?',
                'Mitä koneilla on mielestäsi tekemistä ongelmasi kanssa?',
                'Etkö usko, että tietokoneet voivat auttaa ihmisiä?',
            ]],
        ]],
        ['moi', 0, [
            ['*', ['Hei. Kerro, mikä sinua vaivaa.', 'Moi. Mistä haluaisit puhua?']],
        ]],
        ['olen', 1, [
            ['* olen * @surullinen *', [
                'Ikävä kuulla, että olet (3).',
                'Voitko kertoa, mikä saa sinut tuntemaan näin?',
                'Ei varmasti ole mukavaa olla (3).',
                'Uskotko, että tänne tuleminen auttaa sinua?',
            ]],
            ['* olen * @iloinen *', [
                'Mikä on muuttunut?',
                'Kerro lisää siitä, mikä tuntuu hyvältä.',
            ]],
            ['* olen *', [
                'Kuinka kauan olet ollut (2)?',
                'Tulitko luokseni, koska olet (2)?',
                'Pidätkö normaalina olla (2)?',
                'Nautitko siitä, että olet (2)?',
            ]],
        ]],
        ['haluan', 0, [
            ['* @halu *', [
                'Mitä merkitsisi sinulle, jos saisit (3)?',
                'Miksi haluat (3)?',
                'Oletetaan, että saisit pian (3).',
                'Entä jos et koskaan saisi (3)?',
            ]],
        ]],
        ['tarvitsen', 0, [['*', ['goto haluan']]]],
        ['haluaisin', 0, [['*', ['goto haluan']]]],
        ['en', 0, [
            ['* en voi *', [
                'Mistä tiedät, ettet voi (2)?',
                'Oletko yrittänyt?',
                'Ehkä voisit nyt (2).',
                'Haluatko todella pystyä (2)?',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['tunnen', 0, [
            ['* tunnen *', [
                'Kerro lisää näistä tunteista.',
                'Tunnetko usein (2)?',
                'Mitä tuo tunne tuo mieleesi?',
            ]],
        ]],
        ['ajattelen', 0, [
            ['*', ['Ajatteletko todella niin?', 'Epäiletkö sitä?', 'Oletko varma?']],
        ]],
        ['uskon', 0, [['*', ['goto ajattelen']]]],
        ['minä', 0, [
            ['*', [
                'Voitko kertoa tarkemmin?',
                'Sanotko tuon jostain erityisestä syystä?',
                'Tuo on mielenkiintoista.',
            ]],
        ]],
        ['oletko', 0, [
            ['* oletko *', [
                'Miksi sinua kiinnostaa, olenko (2) vai en?',
                'Luuletko joskus, että olen (2)?',
                'Haluaisitko, etten olisi (2)?',
            ]],
        ]],
        ['olet', 0, [
            ['* olet *', [
                'Miksi luulet, että olen (2)?',
                'Ilahduttaako sinua uskoa, että olen (2)?',
                'Toivotko joskus, että olisit itse (2)?',
            ]],
        ]],
        ['sinä', 0, [
            ['*', [
                'Puhumme sinusta, emme minusta.',
                'Et oikeastaan puhu minusta, ethän?',
                'Mitä tunnet juuri nyt?',
            ]],
        ]],
        ['kyllä', 0, [
            ['*', ['Vaikutat varmalta.', 'Olet varma.', 'Ymmärrän.']],
        ]],
        ['ei', 0, [
            ['* ei kukaan *', ['goto kaikki']],
            ['*', [
                'Sanotko ei vain ollaksesi kielteinen?',
                'Miksi ei?',
                'Olet aika kielteinen.',
            ]],
        ]],
        ['minun', 2, [
            ['$ * minun *', [
                'Liittyykö tämä siihen, että (2)?',
                'Aiemmin sanoit, että (2).',
                'Puhutaan lisää siitä, että (2).',
            ]],
            ['* minun *', [
                'Miksi sanot, että (2)?',
                'Onko sinulle tärkeää, että (2)?',
                'Liittyykö siihen jotain muuta?',
            ]],
        ]],
        ['perhe*', 2, [
            ['*', [
                'Kerro lisää perheestäsi.',
                'Kuka muu perheessäsi tulee mieleen?',
                'Mitä muuta tulee mieleen, kun ajattelet perhettäsi?',
            ]],
        ]],
        ['äiti*', 2, [['*', ['goto perhe*']]]],
        ['äidi*', 2, [['*', ['goto perhe*']]]],
        ['isä*', 2, [['*', ['goto perhe*']]]],
        ['vanhem*', 2, [['*', ['goto perhe*']]]],
        ['sisko*', 2, [['*', ['goto perhe*']]]],
        ['veli*', 2, [['*', ['goto perhe*']]]],
        ['velje*', 2, [['*', ['goto perhe*']]]],
        ['poikaystäv*', 2, [['*', ['goto perhe*']]]],
        ['tyttöystäv*', 2, [['*', ['goto perhe*']]]],
        ['kumppan*', 2, [['*', ['goto perhe*']]]],
        ['miksi', 0, [
            ['*', [
                'Miksi kysyt?',
                'Kiinnostaako tuo kysymys sinua?',
                'Mitä oikeastaan haluat tietää?',
                'Mitä itse ajattelet?',
                'Mikä vastaus miellyttäisi sinua eniten?',
            ]],
        ]],
        ['mitä', 0, [['*', ['goto miksi']]]],
        ['miten', 0, [['*', ['goto miksi']]]],
        ['kuinka', 0, [['*', ['goto miksi']]]],
        ['milloin', 0, [['*', ['goto miksi']]]],
        ['koska', 0, [
            ['*', [
                'Onko tuo todellinen syy?',
                'Tuleeko mieleesi muita syitä?',
                'Selittääkö tuo syy jotain muutakin?',
            ]],
        ]],
        ['kaikki', 2, [
            ['* @kaikki *', [
                'Todellako, (2)?',
                'Tuleeko mieleesi joku tietty henkilö?',
                'Kuka esimerkiksi?',
            ]],
        ]],
        ['kukaan', 2, [['*', ['goto kaikki']]]],
        ['jokainen', 2, [['*', ['goto kaikki']]]],
        ['aina', 1, [
            ['*', [
                'Voitko antaa tarkan esimerkin?',
                'Milloin?',
                'Mitä tapausta ajattelet?',
                'Todellako, aina?',
            ]],
        ]],
        ['koskaan', 1, [['*', ['goto aina']]]],
        ['samanlainen', 10, [
            ['*', [
                'Millä tavalla?',
                'Minkä yhtäläisyyden näet?',
                'Mitä muita yhteyksiä näet?',
            ]],
        ]],
        ['erilai*', 0, [
            ['*', ['Miten se on erilaista?', 'Mitä eroja näet?']],
        ]],
        ['stressi', 3, [
            ['*', [
                'Mikä mielestäsi aiheuttaa tämän paineen?',
                'Kuinka kauan olet tuntenut näin?',
                'Mitä yleensä tapahtuu, kun tunnet näin?',
            ]],
        ]],
        ['koe', 3, [
            ['*', [
                'Mitä kokeet merkitsevät sinulle?',
                'Mitä tapahtuisi, jos koe menisi huonosti?',
                'Ajatteletko kokeitasi usein?',
            ]],
        ]],
        ['yksin*', 3, [
            ['*', [
                'Tunnetko itsesi usein yksinäiseksi?',
                'Milloin viimeksi tunsit olevasi jonkun lähellä?',
            ]],
        ]],
        ['nuk*', 2, [
            ['*', ['Kerro unestasi.', 'Mikä pitää sinut hereillä?']],
        ]],
        ['työ*', 1, [
            ['*', ['Kerro lisää työstäsi.', 'Miltä työsi sinusta tuntuu?']],
        ]],
    ],
];
