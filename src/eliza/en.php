<?php
// ELIZA rules – English. Written in the style of Weizenbaum's DOCTOR script (1966).
// See src/ElizaScript.php for the syntax.
return [
    'initial' => 'How do you do. Please tell me what is troubling you.',
    'final' => 'Goodbye. Thank you for talking to me.',
    'quit' => ['bye', 'goodbye', 'quit', 'exit'],
    'split' => ['but'],
    // Words used to recognise the language (automatic mode).
    'stopwords' => ['i', 'you', 'the', 'and', 'is', 'am', 'my', 'me', 'not', 'to', 'a', 'it', 'feel', 'what',
        'why', 'are', 'have', "i'm", "don't", 'hello', 'hi', 'with', 'about', 'because', 'can', 'want'],

    'pre' => [
        'dont' => "don't", 'cant' => "can't", 'wont' => "won't", 'im' => "i'm",
        'recollect' => 'remember', 'recall' => 'remember', 'dreamt' => 'dreamed',
        'dreams' => 'dream', 'maybe' => 'perhaps', 'certainly' => 'yes',
        'machine' => 'computer', 'machines' => 'computer', 'computers' => 'computer',
        'robot' => 'computer', 'ai' => 'computer', 'chatbot' => 'computer', 'bot' => 'computer',
        'were' => 'was', "you're" => 'you are', "i'm" => 'i am', 'same' => 'alike',
        'identical' => 'alike', 'equivalent' => 'alike', 'mum' => 'mother', 'mom' => 'mother',
        'dad' => 'father', 'stressed' => 'stress', 'anxious' => 'stress', 'worried' => 'stress',
        'exams' => 'exam', 'tests' => 'exam',
    ],

    'post' => [
        'am' => 'are', 'your' => 'my', 'me' => 'you', 'myself' => 'yourself',
        'yourself' => 'myself', 'i' => 'you', 'you' => 'I', 'my' => 'your',
        "i'm" => 'you are', 'mine' => 'yours', 'yours' => 'mine', 'our' => 'your',
    ],

    'synon' => [
        'belief' => ['feel', 'think', 'believe', 'wish'],
        'family' => ['mother', 'father', 'sister', 'brother', 'wife', 'husband', 'partner',
            'children', 'child', 'son', 'daughter', 'parents', 'girlfriend', 'boyfriend'],
        'desire' => ['want', 'need', 'would like'],
        'sad' => ['unhappy', 'depressed', 'sick', 'lonely', 'miserable', 'down', 'empty', 'tired'],
        'happy' => ['elated', 'glad', 'better', 'fine', 'good'],
        'cannot' => ["can't", 'cannot'],
        'everyone' => ['everybody', 'nobody', 'noone', 'no one'],
        'be' => ['am', 'is', 'are', 'was'],
    ],

    // [keyword, rank, [[decomposition, [reassembly, ...]], ...]]
    'keys' => [
        ['xnone', 0, [
            ['*', [
                'Please go on.',
                "I'm not sure I fully understand you.",
                'What does that suggest to you?',
                'Do you feel strongly about discussing such things?',
                'That is interesting. Please continue.',
                'Tell me more about that.',
                'Does talking about this bother you?',
            ]],
        ]],
        ['sorry', 0, [
            ['*', [
                'Please do not apologize.',
                'Apologies are not necessary.',
                'What feelings do you have when you apologize?',
            ]],
        ]],
        ['apologize', 0, [['*', ['goto sorry']]]],
        ['remember', 5, [
            ['* i remember *', [
                'Do you often think of (2)?',
                'Does thinking of (2) bring anything else to mind?',
                'Why do you remember (2) just now?',
                'What is the connection between me and (2)?',
            ]],
            ['* do you remember *', [
                'Did you think I would forget (2)?',
                'Why do you think I should recall (2) now?',
                'What about (2)?',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['if', 3, [
            ['* if *', [
                'Do you think it is likely that (2)?',
                'Do you wish that (2)?',
                'What do you know about (2)?',
                'Really, if (2)?',
            ]],
        ]],
        ['dream', 3, [
            ['*', [
                'What does that dream suggest to you?',
                'Do you dream often?',
                'Who appears in your dreams?',
                'Do you think dreams have something to do with your problem?',
            ]],
        ]],
        ['dreamed', 4, [
            ['* i dreamed *', [
                'Really, (2)?',
                'Have you ever fantasized (2) while you were awake?',
                'Have you dreamed (2) before?',
            ]],
            ['*', ['goto dream']],
        ]],
        ['perhaps', 0, [
            ['*', [
                "You don't seem quite certain.",
                'Why the uncertain tone?',
                "Can't you be more positive?",
                "You aren't sure?",
            ]],
        ]],
        ['name', 15, [
            ['*', [
                'I am not interested in names.',
                "I've told you before, I don't care about names. Please continue.",
            ]],
        ]],
        ['computer', 50, [
            ['*', [
                'Do computers worry you?',
                'Why do you mention computers?',
                'What do you think machines have to do with your problem?',
                "Don't you think computers can help people?",
                'What about machines worries you?',
                'What do you think about machines?',
            ]],
        ]],
        ['hello', 0, [
            ['*', ['How do you do. Please state your problem.', 'Hello. What would you like to talk about?']],
        ]],
        ['hi', 0, [['*', ['goto hello']]]],
        ['am', 0, [
            ['* am i *', [
                'Do you believe you are (2)?',
                'Would you want to be (2)?',
                'Do you wish I would tell you you are (2)?',
                'What would it mean if you were (2)?',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['are', 0, [
            ['* are you *', [
                'Why are you interested in whether I am (2) or not?',
                "Would you prefer if I weren't (2)?",
                'Perhaps I am (2) in your fantasies.',
                'Do you sometimes think I am (2)?',
            ]],
            ['* are *', [
                'Did you think they might not be (2)?',
                'Would you like it if they were not (2)?',
                'What if they were not (2)?',
                'Possibly they are (2).',
            ]],
        ]],
        ['your', 0, [
            ['* your *', [
                'Why are you concerned over my (2)?',
                'What about your own (2)?',
                "Are you worried about someone else's (2)?",
                'Really, my (2)?',
            ]],
        ]],
        ['was', 2, [
            ['* was i *', [
                'What if you were (2)?',
                'Do you think you were (2)?',
                'What would it mean if you were (2)?',
            ]],
            ['* i was *', [
                'Were you really?',
                'Why do you tell me you were (2) now?',
                'Perhaps I already know you were (2).',
            ]],
            ['* was you *', [
                'Would you like to believe I was (2)?',
                'What suggests that I was (2)?',
                'Perhaps I was (2).',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['i', 0, [
            ['* i @desire *', [
                'What would it mean to you if you got (3)?',
                'Why do you want (3)?',
                'Suppose you got (3) soon.',
                'What if you never got (3)?',
            ]],
            ['* i am * @sad *', [
                'I am sorry to hear that you are (3).',
                'Do you think coming here will help you not to be (3)?',
                "I'm sure it's not pleasant to be (3).",
                'Can you explain what made you (3)?',
            ]],
            ['* i am * @happy *', [
                'How have I helped you to be (3)?',
                'What makes you (3) just now?',
                'Can you explain why you are suddenly (3)?',
            ]],
            ['* i @belief i *', [
                'Do you really think so?',
                'But you are not sure you (3).',
                'Do you really doubt you (3)?',
            ]],
            ['* i am *', [
                'Is it because you are (2) that you came to me?',
                'How long have you been (2)?',
                'Do you believe it is normal to be (2)?',
                'Do you enjoy being (2)?',
            ]],
            ['* i @cannot *', [
                "How do you know that you can't (3)?",
                'Have you tried?',
                'Perhaps you could (3) now.',
                'Do you really want to be able to (3)?',
            ]],
            ["* i don't *", [
                "Don't you really (2)?",
                "Why don't you (2)?",
                'Do you wish to be able to (2)?',
                'Does that trouble you?',
            ]],
            ['* i feel *', [
                'Tell me more about such feelings.',
                'Do you often feel (2)?',
                'Do you enjoy feeling (2)?',
                'Of what does feeling (2) remind you?',
            ]],
            ['* i * you *', [
                'Perhaps in your fantasies we (2) each other.',
                'Do you wish to (2) me?',
                'You seem to need to (2) me.',
                'Do you (2) anyone else?',
            ]],
            ['*', [
                'You say (1)?',
                'Can you elaborate on that?',
                'Do you say (1) for some special reason?',
                "That's quite interesting.",
            ]],
        ]],
        ['you', 0, [
            ['* you remind me of *', ['goto alike']],
            ['* you are *', [
                'What makes you think I am (2)?',
                'Does it please you to believe I am (2)?',
                'Do you sometimes wish you were (2)?',
                'Perhaps you would like to be (2).',
            ]],
            ['* you * me *', [
                'Why do you think I (2) you?',
                "You like to think I (2) you – don't you?",
                'What makes you think I (2) you?',
                'Really, I (2) you?',
            ]],
            ['* you *', [
                'We were discussing you – not me.',
                'Oh, I (2)?',
                "You're not really talking about me – are you?",
                'What are your feelings now?',
            ]],
        ]],
        ['yes', 0, [
            ['*', ['You seem to be quite positive.', 'You are sure.', 'I see.', 'I understand.']],
        ]],
        ['no', 0, [
            ['* no one *', ['goto everyone']],
            ['*', [
                'Are you saying no just to be negative?',
                'You are being a bit negative.',
                'Why not?',
                "Why 'no'?",
            ]],
        ]],
        ['my', 2, [
            ['$ * my *', [
                'Does that have anything to do with the fact that your (2)?',
                'Earlier you said your (2).',
                "Let's discuss further why your (2).",
            ]],
            ['* my * @family *', [
                'Tell me more about your family.',
                'Who else in your family comes to mind?',
                'Your (3)?',
                'What else comes to mind when you think of your (3)?',
            ]],
            ['* my *', [
                'Your (2)?',
                'Why do you say your (2)?',
                'Does that suggest anything else which belongs to you?',
                'Is it important to you that your (2)?',
            ]],
        ]],
        ['can', 0, [
            ['* can you *', [
                "You believe I can (2), don't you?",
                'You want me to be able to (2).',
                'Perhaps you would like to be able to (2) yourself.',
            ]],
            ['* can i *', [
                "Whether or not you can (2) depends on you more than on me.",
                'Do you want to be able to (2)?',
                "Perhaps you don't want to (2).",
            ]],
            ['*', ['goto xnone']],
        ]],
        ['what', 0, [
            ['*', [
                'Why do you ask?',
                'Does that question interest you?',
                'What is it you really want to know?',
                'Are such questions much on your mind?',
                'What answer would please you most?',
                'What do you think?',
                'What comes to mind when you ask that?',
            ]],
        ]],
        ['how', 0, [['*', ['goto what']]]],
        ['when', 0, [['*', ['goto what']]]],
        ['because', 0, [
            ['*', [
                'Is that the real reason?',
                "Don't any other reasons come to mind?",
                'Does that reason seem to explain anything else?',
                'What other reasons might there be?',
            ]],
        ]],
        ['why', 0, [
            ["* why don't you *", [
                'Do you believe I do not (2)?',
                'Perhaps I will (2) in good time.',
                'Should you (2) yourself?',
                'You want me to (2)?',
            ]],
            ["* why can't i *", [
                'Do you think you should be able to (2)?',
                'Do you want to be able to (2)?',
                'Do you believe this will help you to (2)?',
                "Have you any idea why you can't (2)?",
            ]],
            ['*', ['goto what']],
        ]],
        ['everyone', 2, [
            ['* @everyone *', [
                'Really, (2)?',
                'Surely not (2).',
                'Can you think of anyone in particular?',
                'Who, for example?',
                'Are you thinking of a very special person?',
            ]],
        ]],
        ['everybody', 2, [['*', ['goto everyone']]]],
        ['nobody', 2, [['*', ['goto everyone']]]],
        ['always', 1, [
            ['*', [
                'Can you think of a specific example?',
                'When?',
                'What incident are you thinking of?',
                'Really, always?',
            ]],
        ]],
        ['never', 1, [['*', ['goto always']]]],
        ['alike', 10, [
            ['*', [
                'In what way?',
                'What resemblance do you see?',
                'What does that similarity suggest to you?',
                'What other connections do you see?',
                'How?',
            ]],
        ]],
        ['like', 10, [
            ['* @be * like *', ['goto alike']],
            ['*', ['goto xnone']],
        ]],
        ['different', 0, [
            ['*', [
                'How is it different?',
                'What differences do you see?',
                'What does that difference suggest to you?',
            ]],
        ]],
        ['stress', 3, [
            ['*', [
                'What do you think is causing this pressure?',
                'How long have you felt this way?',
                'What usually happens when you feel like this?',
                'Tell me more about what worries you.',
            ]],
        ]],
        ['exam', 3, [
            ['*', [
                'What do exams mean to you?',
                'What would happen if the exam went badly?',
                'Do you often think about your exams?',
            ]],
        ]],
        ['alone', 3, [
            ['*', [
                'Do you often feel alone?',
                'When did you last feel close to someone?',
                'What does being alone mean to you?',
            ]],
        ]],
        ['sleep', 2, [
            ['*', [
                'Tell me about your sleep.',
                'What keeps you awake?',
                'Does your sleep have something to do with your problem?',
            ]],
        ]],
        ['work', 1, [
            ['*', [
                'Tell me more about your work.',
                'How do you feel about your work?',
                'Does your work trouble you?',
            ]],
        ]],
    ],
];
