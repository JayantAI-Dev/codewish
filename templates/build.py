#!/usr/bin/env python3
"""Builds every template page (templates/<id>/index.html) and the public list (templates/catalog.json)
from the TEMPLATES below. Run: python3 templates/build.py   (then make thumbnails with thumbs.py)
Demo content uses made-up names only (Golu, Riya, Ananya, Kabir...)."""
import json, os, html

HERE = os.path.dirname(os.path.abspath(__file__))
MOTIONS = ["Wave out the candles", "Smile to reveal", "Clap to pop", "Run to unlock"]

photos = lambda caps: [{"cap": c, "k": i} for i, c in enumerate(caps)]

TEMPLATES = [
# ---------------- Birthday surprise ----------------
{"id": "bday-balloon-bash", "occ": "Birthday surprise", "name": "Balloon Bash", "tagline": "Pastel balloons, a sweet letter and your best photos. Clap to pop every balloon.",
 "sections": ["Clap to pop", "Love letter", "Photo gallery"],
 "theme": {"bg": "#fff4f6", "paper": "#ffffff", "ink": "#3a1b2b", "muted": "#7a5866", "a": "#ef5d8b", "b": "#8fc7ff", "s": "#ffd6e2", "g": "#ffc94d", "head": "Fredoka", "body": "Nunito", "hand": "Caveat", "layout": "classic", "hero": "balloons", "deco": ["sparkle", "heart"], "finaleArt": "gift"},
 "demo": {"to": "Riya", "from": "Golu", "kicker": "It's your day, Riya!", "title": "Happy birthday, Riya!", "sub": "A tiny corner of the internet, made just for you. Scroll slowly, there are surprises.",
   "motionTitle": "Clap to pop", "motionKick": "Make some noise", "motionReveal": "Every balloon was a wish for you. All of them came true. 🎈",
   "letter": "Riya,\n\nHappy birthday to the person who laughs at her own jokes before finishing them, and somehow makes everyone else laugh too.\n\nThank you for every late-night call, every terrible selfie and every time you showed up without being asked. This year, I hope you get everything you keep wishing for quietly.\n\nLove you loads.", "sign": "— Golu",
   "photos": photos(["Our first trip 🏖️", "That rooftop sunset", "Chai & chaos", "Mountains, finally!"]),
   "finalTitle": "Happy birthday, Riya!", "final": "Here's to more chai, more trips and more of you. 💗"}},
{"id": "bday-midnight-cake", "occ": "Birthday surprise", "name": "Midnight Cake", "tagline": "A starry night, a glowing cake and the reasons they're your favourite. Wave out the candles.",
 "sections": ["Wave out the candles", "Reasons I love you", "Love letter"],
 "theme": {"bg": "#12112b", "paper": "#1c1b3d", "ink": "#f4efff", "muted": "#b9b2dc", "a": "#ffb86b", "b": "#8b7bff", "s": "#2d2a63", "g": "#ffd98a", "on": "#1a1030", "head": "Fraunces", "body": "Figtree", "hand": "Caveat", "layout": "night", "hero": "cake", "deco": ["star", "sparkle"], "decoOpacity": .7, "finaleArt": "moon"},
 "demo": {"to": "Arjun", "from": "Meera", "kicker": "12:00 am, just for you", "title": "Make a wish, Arjun", "sub": "The candles are lit and the stars are out. This one is all yours.",
   "motionKick": "Close your eyes, make a wish", "motionReveal": "Wish made. Now let me tell you something…",
   "reasons": ["You remember how I take my coffee", "Your terrible puns (don't stop)", "The way you hype up your friends", "You never let me walk home alone", "Your 2 am voice notes", "You make ordinary days feel like trips"],
   "letter": "Arjun,\n\nAnother year of you, and somehow you keep getting better at being you.\n\nThank you for the patience, the playlists and the pep talks. I hope this year is soft on you, loud with laughter and full of things that make you proud.\n\nHappy birthday, star.", "sign": "— Meera",
   "finalTitle": "Happy birthday, Arjun!", "final": "May this year be your brightest one yet. ✨"}},
{"id": "bday-polaroid-diary", "occ": "Birthday surprise", "name": "Polaroid Diary", "tagline": "A scrapbook of your story: photos, a timeline, a countdown and a letter. Smile to reveal the last page.",
 "sections": ["Smile to reveal", "Photo gallery", "Memory timeline", "Countdown", "Love letter"],
 "theme": {"bg": "#f6eedf", "paper": "#fffaf1", "ink": "#3b2a20", "muted": "#7d6553", "a": "#c45a3c", "b": "#e6b87a", "s": "#efdcc3", "g": "#d9a441", "head": "Gloock", "body": "Work Sans", "hand": "Gaegu", "layout": "scrapbook", "hero": "gift", "deco": ["sparkle"], "decoOpacity": .35, "finaleArt": "heart"},
 "demo": {"to": "Ananya", "from": "Rohan", "kicker": "Chapter 24", "title": "The Ananya diary", "sub": "Every page is a memory. The last one is a secret, and it needs a smile.",
   "smileSecret": "You are the best thing that ever happened to my camera roll. 📸", "motionReveal": "Smile caught! Best page in the diary.",
   "photos": photos(["Page 1: the day we met", "Page 7: Goa, finally", "Page 12: your graduation", "Page 19: our silly café"]),
   "timeline": [{"when": "2019", "title": "The first hello", "text": "A borrowed pen in the library, never returned."}, {"when": "2021", "title": "Road trip era", "text": "Three states, one broken AC and the best playlist."}, {"when": "2023", "title": "Big wins", "text": "Your first job, my loudest cheering."}, {"when": "Today", "title": "Your birthday", "text": "And this little diary, just for you."}],
   "cdTitle": "The party starts in", "cdNote": "When it hits zero, open your door. 🎁",
   "letter": "Ananya,\n\nIf this diary had a hundred pages, you'd still be on every one of them.\n\nHappy birthday to my favourite plot twist. Keep being curious, kind and a little bit chaotic.", "sign": "— Rohan",
   "finalTitle": "Happy birthday, Ananya!", "final": "Here's to the next chapter. 💛"}},
{"id": "bday-confetti-arcade", "occ": "Birthday surprise", "name": "Confetti Arcade", "tagline": "Bright, playful and full of games: a mini game, a quiz, reasons cards and a wishes wall. Clap to pop.",
 "sections": ["Clap to pop", "Mini game", "Quiz about you two", "Reasons I love you", "Friends' wishes wall"],
 "theme": {"bg": "#fff3c9", "paper": "#ffffff", "ink": "#24124a", "muted": "#5c4a86", "a": "#7b3fe4", "b": "#ff6fb1", "s": "#ffe08a", "g": "#25c7b0", "head": "Bungee", "body": "Nunito", "hand": "Gochi Hand", "layout": "arcade", "hero": "balloons", "deco": ["star", "sparkle"], "decoOpacity": .6, "finaleArt": "gift"},
 "demo": {"to": "Kabir", "from": "the gang", "kicker": "Level up!", "title": "Kabir turns 21!", "sub": "Player one, your birthday quest starts now. Win every level for the final surprise.",
   "motionReveal": "Level complete! Party unlocked 🎉", "gmTitle": "Catch the hearts", "gmWin": "High score: infinite. Just like our love for you. 🏆",
   "quiz": [{"q": "Kabir's go-to late-night snack?", "opts": ["Maggi", "Salad", "Cornflakes"], "a": 0, "yes": "Obviously, Maggi!", "no": "Nope, it's always Maggi 😂"}, {"q": "How late is Kabir usually?", "opts": ["On time", "10 minutes", "Next day"], "a": 2, "yes": "Legendary.", "no": "Come on, it's 'next day' 😄"}, {"q": "His most-used emoji?", "opts": ["😂", "🙏", "🔥"], "a": 0}, {"q": "Best Kabir quality?", "opts": ["All of them", "All of them", "All of them"], "a": 1, "yes": "Correct answer! 💜", "no": "Also correct, honestly"}],
   "reasons": ["You're the group's DJ", "You always split the bill fairly", "Your laugh is contagious", "You never skip a birthday", "You give the best hugs", "You're just Kabir. That's enough."],
   "wishes": [{"name": "Riya", "text": "Happy 21st, legend! Never change. 🎉"}, {"name": "Golu", "text": "To more road trips and fewer wrong turns."}, {"name": "Meera", "text": "Thanks for making college fun. Love you!"}, {"name": "Arjun", "text": "Party's on you this time 😉"}, {"name": "Ishaan", "text": "Best friend, best human. Happy birthday!"}],
   "finalTitle": "Happy 21st, Kabir!", "final": "Game over? Nah. This is just level 21. 🎮"}},
{"id": "bday-garden-party", "occ": "Birthday surprise", "name": "Garden Party", "tagline": "Soft florals, a timeline, letters, photos, reasons and wishes from everyone. Wave out the candles.",
 "sections": ["Wave out the candles", "Photo gallery", "Memory timeline", "Love letter", "Reasons I love you", "Friends' wishes wall"],
 "theme": {"bg": "#f4f6ef", "paper": "#ffffff", "ink": "#28382c", "muted": "#5f7264", "a": "#c96f86", "b": "#9fbf9a", "s": "#f3dde3", "g": "#d9a85b", "leaf": "#7ea57e", "head": "Cormorant Garamond", "body": "Mulish", "hand": "Dancing Script", "layout": "garden", "hero": "bouquet", "deco": ["petal", "sparkle"], "finaleArt": "bouquet"},
 "demo": {"to": "Maa", "from": "Riya & Golu", "kicker": "For the one who made us", "title": "Happy birthday, Maa", "sub": "Flowers for the woman who has always been our garden.",
   "motionKick": "Make a wish, Maa", "motionReveal": "We wished for your smile, forever. 🌷",
   "photos": photos(["Your famous Sunday kitchen", "Holi, 2018", "Our first family trip", "You, laughing at Papa's jokes"]),
   "timeline": [{"when": "1975", "title": "A little girl in Jaipur", "text": "With braids, big dreams and a bigger heart."}, {"when": "1999", "title": "Our home begins", "text": "A tiny flat, a lot of love."}, {"when": "2010s", "title": "Raising two storms", "text": "Somehow you stayed calm through all of it."}, {"when": "Today", "title": "Your day", "text": "Now it's our turn to look after you."}],
   "letter": "Maa,\n\nYou taught us how to be kind before we could spell it. Every good thing in us started with you.\n\nThis birthday, we want you to rest, laugh and be spoilt. You deserve all the flowers in the world.", "sign": "— Riya & Golu",
   "reasons": ["Your aloo paratha Sundays", "You always know when something's wrong", "Your hugs fix everything", "You never stopped believing in us", "Your garden, your pride", "You're our home"],
   "wishes": [{"name": "Papa", "text": "Thirty years and you still make my day. Happy birthday, my love."}, {"name": "Nani", "text": "Jeeti raho, beta. God bless you always."}, {"name": "Meera aunty", "text": "To the best friend and the best cook! 🎂"}, {"name": "Kabir", "text": "Happy birthday, aunty! Thank you for all the food 😄"}],
   "finalTitle": "Happy birthday, Maa", "final": "Thank you for everything. We love you more than words. 🌸"}},
{"id": "bday-starry-sky", "occ": "Birthday surprise", "name": "Starry Sky", "tagline": "A galaxy of surprises: countdown, quiz, photos, a letter and a mini game. Run to unlock.",
 "sections": ["Run to unlock", "Countdown", "Quiz about you two", "Photo gallery", "Love letter", "Mini game"],
 "theme": {"bg": "#1b0f3a", "paper": "#26174f", "ink": "#f3ecff", "muted": "#c1b3ea", "a": "#ff7ab6", "b": "#6fd3ff", "s": "#3a2a72", "g": "#ffe27a", "on": "#1b0f3a", "head": "Righteous", "body": "Outfit", "hand": "Caveat", "layout": "night", "hero": "moon", "deco": ["star", "sparkle"], "decoOpacity": .8, "finaleArt": "star"},
 "demo": {"to": "Ishaan", "from": "Ananya", "kicker": "To the moon and back", "title": "Ishaan, you're out of this world", "sub": "Your birthday mission has six stops. The last one needs you to run.",
   "motionKick": "Final mission", "motionReveal": "Unlocked: a weekend trip, just us two. 🚀", "cdTitle": "Lift-off in",
   "quiz": [{"q": "Our first movie together?", "opts": ["Interstellar", "3 Idiots", "Inception"], "a": 0}, {"q": "Where did we have our first chai?", "opts": ["College canteen", "Railway station", "Your terrace"], "a": 2}, {"q": "My nickname for you?", "opts": ["Astro", "Ishu", "Captain"], "a": 1}],
   "photos": photos(["Stargazing night", "The planetarium", "Our rooftop", "Sunrise trek"]),
   "letter": "Ishaan,\n\nYou make the whole universe feel a little smaller and a lot warmer.\n\nHappy birthday to my favourite astronaut. Keep reaching for the stars, I'll be right here cheering.", "sign": "— Ananya",
   "gmTitle": "Catch the stars", "gmWin": "You caught them all. The brightest one is you. ⭐",
   "finalTitle": "Happy birthday, Ishaan!", "final": "To infinity and every year after. 🌙"}},

# ---------------- Wedding invite ----------------
{"id": "wed-marigold-mornings", "occ": "Wedding invite", "name": "Marigold Mornings", "tagline": "Sunny marigold garlands and haldi yellows. Guests wave to light the diyas.",
 "sections": ["Wave out the candles", "Photo gallery", "Memory timeline"],
 "theme": {"bg": "#fff8e6", "paper": "#ffffff", "ink": "#3a2a10", "muted": "#7a6440", "a": "#d9730d", "b": "#f7c548", "s": "#fde7b0", "g": "#c99319", "leaf": "#3d7a3a", "head": "Yeseva One", "body": "Lato", "hand": "Great Vibes", "layout": "classic", "cover": "toran", "orn": "kalash", "motionStyle": "diyas", "deco": ["marigold", "petal"], "decoOpacity": .5, "finaleArt": "diya"},
 "wedding": {"names": ["Ananya", "Kabir"], "date": "Sunday, 14 February 2027", "hosts": "Mrs & Mr Sharma and Mrs & Mr Mehta invite you to celebrate the wedding of their children", "inDays": 52,
   "events": [{"name": "Haldi", "date": "Sat, 13 Feb", "time": "10:00 am", "venue": "The Courtyard, Jaipur"}, {"name": "Sangeet", "date": "Sat, 13 Feb", "time": "7:30 pm", "venue": "Rambagh Lawns, Jaipur"}, {"name": "Wedding", "date": "Sun, 14 Feb", "time": "8:00 pm", "venue": "Jai Mahal Gardens, Jaipur"}], "dress": ["Haldi: yellow", "Sangeet: anything sparkly", "Wedding: traditional"]},
 "demo": {"bless": "॥ Shubh Vivah ॥", "motionReveal": "Thank you for your blessings. 🪔", "motionKick": "Begin with a blessing",
   "photos": photos(["Where it all began", "The proposal", "Our first Diwali", "Mehendi trial 😄"]),
   "timeline": [{"when": "2020", "title": "A wrong number", "text": "Kabir dialled the wrong Ananya. Best mistake ever."}, {"when": "2023", "title": "The proposal", "text": "On a rooftop in Udaipur, with too many fairy lights."}, {"when": "2027", "title": "Forever starts", "text": "And we want you there."}],
   "finalTitle": "See you there!", "final": "Your presence is the only gift we need. 💛"}},
{"id": "wed-ivory-gold", "occ": "Wedding invite", "name": "Ivory & Gold", "tagline": "Minimal, elegant and modern: ivory, gold lines and lots of breathing room. Smile to reveal.",
 "sections": ["Smile to reveal", "Love letter", "Photo gallery"],
 "theme": {"bg": "#fbf8f1", "paper": "#fffdf8", "ink": "#24211c", "muted": "#6f685c", "a": "#9a7b3c", "b": "#e9dfc9", "s": "#f1ead9", "g": "#b8954d", "head": "Cormorant Garamond", "body": "Jost", "hand": "Italiana", "layout": "minimal", "cover": "arch", "deco": ["sparkle"], "decoOpacity": .3, "finaleArt": "sparkle"},
 "wedding": {"names": ["Meera", "Arjun"], "date": "Saturday, 6 March 2027", "hosts": "With joy, the families of Meera and Arjun invite you", "inDays": 72,
   "events": [{"name": "Engagement", "date": "Fri, 5 Mar", "time": "6:00 pm", "venue": "The Leela, Mumbai"}, {"name": "Wedding", "date": "Sat, 6 Mar", "time": "7:00 pm", "venue": "Taj Lands End, Mumbai"}], "dress": ["Ivory, beige and gold"]},
 "demo": {"bless": "Together with their families", "letterTitle": "A note from us", "letterKick": "Open it", "smileSecret": "Meera & Arjun · 06.03.2027", "motionKick": "Smile for the couple", "motionReveal": "Thank you for smiling with us.",
   "letter": "Dear family and friends,\n\nWe met by chance and chose each other on purpose. Now we're ready for forever, and we'd love you to be there.\n\nCome for the vows, stay for the dancing.", "sign": "— Meera & Arjun",
   "photos": photos(["Paris, 2024", "The yes", "Sunday mornings", "Us"]),
   "finalTitle": "We can't wait", "final": "With love, Meera & Arjun"}},
{"id": "wed-royal-rajasthani", "occ": "Wedding invite", "name": "Royal Rajasthani", "tagline": "Maroon and gold palace arches, a blessings wall and a couple quiz. Clap to shower petals.",
 "sections": ["Clap to pop", "Photo gallery", "Memory timeline", "Friends' wishes wall", "Quiz about you two"],
 "theme": {"bg": "#3b0a1a", "paper": "#4a1124", "ink": "#fbe9d0", "muted": "#e2c49a", "a": "#f0c36a", "b": "#b0213f", "s": "#5c1730", "g": "#d9a83f", "on": "#3b0a1a", "head": "Rozha One", "body": "Lato", "hand": "Great Vibes", "layout": "royal", "cover": "arch", "orn": "kalash", "motionStyle": "petals", "deco": ["petal", "sparkle"], "decoOpacity": .5, "finaleArt": "lotus"},
 "wedding": {"names": ["Riya", "Golu"], "date": "Friday, 26 February 2027", "hosts": "Rathore and Singh families request the pleasure of your company", "inDays": 64,
   "events": [{"name": "Mehendi", "date": "Wed, 24 Feb", "time": "4:00 pm", "venue": "Haveli Courtyard, Udaipur"}, {"name": "Sangeet", "date": "Thu, 25 Feb", "time": "8:00 pm", "venue": "Lake Palace Lawns, Udaipur"}, {"name": "Baraat & Wedding", "date": "Fri, 26 Feb", "time": "7:00 pm", "venue": "City Palace, Udaipur"}], "dress": ["Mehendi: green", "Sangeet: royal blues", "Wedding: maroon & gold"]},
 "demo": {"bless": "॥ Shri Ganeshaya Namah ॥", "motionReveal": "Petals for the couple! Thank you. 🌸",
   "photos": photos(["Our first trip to Udaipur", "Roka day", "The ring", "Family dinner chaos"]),
   "timeline": [{"when": "2018", "title": "College fest", "text": "She won the debate, he lost his heart."}, {"when": "2022", "title": "Families meet", "text": "Two Rajasthani families, one very long lunch."}, {"when": "2027", "title": "The big day", "text": "Under the palace lights, with all of you."}],
   "wwTitle": "Blessings wall", "wwKick": "Leave your blessings", "wishes": [{"name": "Dadi", "text": "Sada khush raho, mere bachchon."}, {"name": "Meera", "text": "Finally! I called this in 2018 😄"}, {"name": "Arjun & family", "text": "Wishing you a lifetime of love and laughter."}, {"name": "College gang", "text": "See you on the dance floor! 💃"}],
   "qzTitle": "How well do you know the couple?", "quiz": [{"q": "Who said 'I love you' first?", "opts": ["Riya", "Golu", "Both at once"], "a": 1}, {"q": "Their favourite date spot?", "opts": ["A lake café", "Movie theatre", "Street food lane"], "a": 2}, {"q": "Who is always late?", "opts": ["Riya", "Golu", "Never late"], "a": 0, "yes": "Haha, yes 😄"}],
   "finalTitle": "Padharo Mhare Des", "final": "Your blessings make our celebration complete. 🙏"}},
{"id": "wed-temple-bells", "occ": "Wedding invite", "name": "Temple Bells", "tagline": "South Indian temple gold, jasmine strings and banana leaves. Guests wave to light the lamps.",
 "sections": ["Wave out the candles", "Photo gallery", "Love letter", "Memory timeline", "Friends' wishes wall"],
 "theme": {"bg": "#fff6ea", "paper": "#ffffff", "ink": "#3d1410", "muted": "#7a4c3c", "a": "#b3261e", "b": "#2f7a3b", "s": "#fbe1c7", "g": "#c9922a", "leaf": "#2f7a3b", "head": "Marcellus", "body": "Mukta", "hand": "Great Vibes", "layout": "royal", "cover": "toran", "orn": "bell", "motionStyle": "diyas", "deco": ["sparkle", "petal"], "decoOpacity": .4, "finaleArt": "lotus"},
 "wedding": {"names": ["Lakshmi", "Karthik"], "date": "Thursday, 11 March 2027", "hosts": "Mr & Mrs Iyer and Mr & Mrs Reddy cordially invite you", "inDays": 77,
   "events": [{"name": "Nalangu", "date": "Wed, 10 Mar", "time": "5:00 pm", "venue": "Iyer Residence, Chennai"}, {"name": "Muhurtham", "date": "Thu, 11 Mar", "time": "7:30 am", "venue": "Sri Kapaleeshwarar Kalyana Mandapam, Chennai"}, {"name": "Reception", "date": "Thu, 11 Mar", "time": "7:00 pm", "venue": "ITC Grand Chola, Chennai"}], "dress": ["Silk sarees & veshtis welcome"]},
 "demo": {"bless": "॥ Shubha Vivaha ॥", "motionTitle": "Wave to light the lamps", "motionReveal": "The lamps are lit. Thank you for your blessings. 🪔",
   "letterTitle": "A note from the couple", "letter": "Dear all,\n\nWith the blessings of our elders, we begin a new journey together. It would mean the world to have you there.\n\nCome hungry: the banana-leaf lunch is legendary.", "sign": "— Lakshmi & Karthik",
   "photos": photos(["Marina mornings", "Our nichayathartham", "Temple visit", "The two of us"]),
   "timeline": [{"when": "2019", "title": "Music class", "text": "Same Carnatic class, same wrong notes."}, {"when": "2024", "title": "Families say yes", "text": "Horoscopes matched. So did our playlists."}, {"when": "2027", "title": "Muhurtham", "text": "At sunrise, with your blessings."}],
   "wwTitle": "Blessings from family", "wishes": [{"name": "Paati", "text": "Nalla irunga, kanna. God bless you both."}, {"name": "Priya", "text": "My best friend is getting married! 😭💛"}, {"name": "Reddy family", "text": "Welcome to the family, Lakshmi!"}],
   "finalTitle": "With your blessings", "final": "Lakshmi & Karthik, with love. 🌺"}},
{"id": "wed-pastel-garden", "occ": "Wedding invite", "name": "Pastel Garden", "tagline": "Blush, sage and soft florals for a garden wedding. Smile to reveal, plus quiz and wishes.",
 "sections": ["Smile to reveal", "Photo gallery", "Memory timeline", "Love letter", "Quiz about you two", "Friends' wishes wall"],
 "theme": {"bg": "#f7f3ef", "paper": "#ffffff", "ink": "#33302d", "muted": "#706a63", "a": "#c27a8a", "b": "#a9c3a4", "s": "#f1e1e3", "g": "#c9a46a", "leaf": "#8fae8a", "head": "Playfair Display", "body": "Nunito Sans", "hand": "Parisienne", "layout": "garden", "cover": "arch", "deco": ["petal", "sparkle"], "finaleArt": "bouquet"},
 "wedding": {"names": ["Ishita", "Rohan"], "date": "Sunday, 21 March 2027", "hosts": "With love, the Kapoor and Malhotra families invite you", "inDays": 87,
   "events": [{"name": "Mehendi brunch", "date": "Sat, 20 Mar", "time": "11:00 am", "venue": "The Garden House, Goa"}, {"name": "Wedding", "date": "Sun, 21 Mar", "time": "5:00 pm", "venue": "Sea Breeze Lawns, Goa"}, {"name": "After party", "date": "Sun, 21 Mar", "time": "9:30 pm", "venue": "The Beach Deck, Goa"}], "dress": ["Pastels", "Comfortable shoes for the lawn"]},
 "demo": {"bless": "Two hearts, one garden", "smileSecret": "Ishita & Rohan · 21.03.2027 · Goa", "motionKick": "Smile for us", "motionReveal": "Thank you for that smile!",
   "photos": photos(["Beach day", "The proposal", "Lazy Sundays", "Our dog, Biscuit"]),
   "timeline": [{"when": "2021", "title": "A dating app", "text": "Two swipes, one bad joke, a great first date."}, {"when": "2025", "title": "Goa proposal", "text": "At sunset. She said yes before he finished."}, {"when": "2027", "title": "The garden wedding", "text": "Barefoot, flowers everywhere, you there."}],
   "letterTitle": "A note from us", "letter": "Dear friends,\n\nWe're getting married in a garden by the sea, and it won't be complete without you.\n\nExpect flowers, fairy lights and far too much dessert.", "sign": "— Ishita & Rohan",
   "quiz": [{"q": "Who planned the first date?", "opts": ["Ishita", "Rohan", "The app"], "a": 0}, {"q": "Their dog's name?", "opts": ["Cookie", "Biscuit", "Mango"], "a": 1}, {"q": "Who cries at movies?", "opts": ["Rohan", "Ishita", "Both"], "a": 2}],
   "wishes": [{"name": "Ananya", "text": "The cutest couple in Goa! 💐"}, {"name": "Kabir", "text": "Rohan, you got lucky. Congrats!"}, {"name": "Mom", "text": "So proud of you both. Love you."}],
   "finalTitle": "See you in the garden", "final": "Ishita & Rohan 🌿"}},
{"id": "wed-starlit-sangeet", "occ": "Wedding invite", "name": "Starlit Sangeet", "tagline": "Midnight blue, fairy lights and party energy: a game, a quiz and a wishes wall. Clap to shower petals.",
 "sections": ["Clap to pop", "Mini game", "Photo gallery", "Memory timeline", "Friends' wishes wall", "Quiz about you two"],
 "theme": {"bg": "#0e1733", "paper": "#18234a", "ink": "#eef1ff", "muted": "#aeb8e6", "a": "#f6c66b", "b": "#7ea7ff", "s": "#243266", "g": "#f6c66b", "on": "#0e1733", "head": "Cinzel Decorative", "body": "Poppins", "hand": "Great Vibes", "layout": "night", "cover": "toran", "orn": "lotus", "motionStyle": "petals", "deco": ["star", "sparkle"], "decoOpacity": .7, "finaleArt": "star"},
 "wedding": {"names": ["Naina", "Aditya"], "date": "Saturday, 17 April 2027", "hosts": "The Khanna and Bose families invite you to dance with us", "inDays": 114,
   "events": [{"name": "Cocktail", "date": "Thu, 15 Apr", "time": "8:00 pm", "venue": "Skyline Terrace, Delhi"}, {"name": "Sangeet", "date": "Fri, 16 Apr", "time": "7:30 pm", "venue": "The Grand Ballroom, Delhi"}, {"name": "Wedding", "date": "Sat, 17 Apr", "time": "9:00 pm", "venue": "Lotus Farms, Delhi"}], "dress": ["Sangeet: bling it on", "Wedding: Indian formal"]},
 "demo": {"bless": "Let the celebrations begin", "motionReveal": "What a cheer! See you on the dance floor. ✨", "gmTitle": "Catch the hearts", "gmWin": "You're officially on the dance team. 💃",
   "photos": photos(["Our first dance", "Concert night", "The ring", "Late-night drives"]),
   "timeline": [{"when": "2017", "title": "Dance practice", "text": "Paired up for a college sangeet. Never let go."}, {"when": "2024", "title": "The question", "text": "Under the stars, with a guitar and shaking hands."}, {"when": "2027", "title": "Sangeet night", "text": "Bring your best moves."}],
   "wwTitle": "Wishes for Naina & Aditya", "wishes": [{"name": "Riya", "text": "Save me a spot on the dance floor! 🪩"}, {"name": "Bose family", "text": "Welcome home, Naina!"}, {"name": "Golu", "text": "Finally, a wedding with a proper DJ."}],
   "quiz": [{"q": "Their first dance song?", "opts": ["A Bollywood classic", "A Punjabi banger", "A slow English song"], "a": 0}, {"q": "Who's the better dancer?", "opts": ["Naina", "Aditya", "Let's not fight"], "a": 2, "yes": "Diplomatic! 😄"}],
   "finalTitle": "Let's dance!", "final": "Naina & Aditya ✨"}},
]

PAGE = """<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{title} · Dearest template</title>
<meta name="description" content="{desc}">
<meta property="og:type" content="website"><meta property="og:site_name" content="Dearest">
<meta property="og:title" content="{title} · a Dearest template"><meta property="og:description" content="{desc}">
<meta property="og:url" content="https://fromdearest.tech/templates/{id}/"><meta property="og:image" content="https://fromdearest.tech/templates/{id}/thumb.jpg">
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="/templates/engine.css?v={v}">
</head><body>
<script>window.TPL = {cfg};</script>
<script src="/templates/art.js?v={v}"></script>
<script src="/templates/engine.js?v={v}"></script>
</body></html>
"""

def main():
    return print('templates are being redesigned; build.py is off')
    v = os.environ.get('V', '1')
    cat = []
    for t in TEMPLATES:
        t = dict(t); t['count'] = len(t['sections'])
        assert t['count'] in (3, 5, 6), t['id']
        assert sum(1 for s in t['sections'] if s in MOTIONS) == 1, t['id'] + ': exactly one motion magic'
        d = os.path.join(HERE, t['id']); os.makedirs(d, exist_ok=True)
        cfg = json.dumps(t, ensure_ascii=False).replace('</', '<\\/')
        with open(os.path.join(d, 'index.html'), 'w') as f:
            f.write(PAGE.format(title=html.escape(t['name']), desc=html.escape(t['tagline']), id=t['id'], v=v, cfg=cfg))
        cat.append({k: t[k] for k in ('id', 'occ', 'name', 'tagline', 'sections', 'count')} | {
            'motion': next(s for s in t['sections'] if s in MOTIONS), 'motionLabel': {'diyas': 'Wave to light the diyas', 'petals': 'Clap to shower petals'}.get(t['theme'].get('motionStyle'), next(s for s in t['sections'] if s in MOTIONS)), 'thumb': f"/templates/{t['id']}/thumb.jpg",
            'colors': [t['theme']['bg'], t['theme']['a'], t['theme'].get('g') or t['theme']['b']]})
    with open(os.path.join(HERE, 'catalog.json'), 'w') as f:
        json.dump({'v': 1, 'templates': cat}, f, ensure_ascii=False, indent=1)
    print(len(cat), 'templates built')

if __name__ == '__main__':
    main()
