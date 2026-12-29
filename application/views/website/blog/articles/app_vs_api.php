<p>Many Indian shops already sell on WhatsApp. A customer asks if a size is in stock, sends a photo of a packet, or wants the amount on UPI. The reply often comes from a phone in the shop, on the bike, or after the shutter is down. That phone is usually running the WhatsApp Business App. The app is a solid start. It is not the only official way to use WhatsApp for a business.</p>

<p>This guide explains the Business App and the WhatsApp Business API for a shop, a clinic desk, or any small business in India. Talk AI Pilot connects through the official WhatsApp Cloud API. Only WhatsApp is live, so this article stays on WhatsApp.</p>

<h2>What the WhatsApp Business App is</h2>

<p>The WhatsApp Business App is the free app from Meta. You install it on a phone, then add a business profile: the shop name, the address, the hours, and a short description. You can add a catalogue, save quick replies for lines you type every day, and label chats so an order is easier to find.</p>

<p>The app is built around one phone. You can link another device, but the daily habit is still one person holding that handset. You answer by typing, or by tapping a saved reply. A greeting can go out the first time someone messages you. An away note can go out when you mark yourself away. Those notes help. They are not a chatbot that checks today's stock, builds a cart, or sends a payment link.</p>

<p>The app also has broadcasts: one note to people who already saved your number. WhatsApp caps the list size. That is enough for a short message to regular customers. It is not an approved template, and it is not a reason to write to people who never contacted the shop. If one owner still answers every chat, the app is often enough.</p>

<h2>What the WhatsApp Business API is</h2>

<p>The WhatsApp Business API is Meta's official connection for software. The current version is also called the WhatsApp Cloud API. Customers still message your business number from normal WhatsApp. On your side, the chat runs in software: a shared inbox, a chatbot, or both.</p>

<p>The number is registered on a Meta Business account. The display name, the name at the top of the chat, goes to Meta for review. A bot can answer questions that follow a pattern. A person opens the same thread when a question needs a decision.</p>

<p>During an open chat, the reply can be a normal message. A note you start later, such as "your order is out for delivery", is usually a template. You submit the wording, and Meta approves it before the software can send it. This is the path a WhatsApp API chatbot in India uses. Talk AI Pilot uses that official Cloud API connection. It does not drive a personal WhatsApp account by scanning a phone screen.</p>

<h2>App and API, side by side</h2>

<h3>Users and devices</h3>

<p>On the Business App, the conversation sits on the phone where you installed it. If that phone is at the market, the counter cannot answer. On the API, the same number connects to an inbox. Two people can reply without passing a handset across the shop. The customer still sees one number.</p>

<h3>Automation</h3>

<p>The app can send a greeting, an away note, and quick replies you tap yourself. It will not look up today's price. The API replies from facts you stored: price, stock, delivery area, and shop hours. The bot should not invent a price.</p>

<h3>Broadcasts and templates</h3>

<p>The app uses broadcast lists, sent from the phone to people who saved your number. The API uses templates for messages you start after the open chat has ended. Meta reviews each template. Use one for a real reason, such as an order update. A template is not permission to message strangers.</p>

<h3>Chatbot and integrations</h3>

<p>The app has no official place for a sales chatbot, a catalogue that follows your stock, or a payment link that comes back as paid. You type, paste a UPI ID, and check the phone later. The API is built for those connections. A bot can show a product, keep a cart, and hand the chat to a person. See <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">orders and UPI payments on WhatsApp</a> and the <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">small-business guide</a>.</p>

<h3>Green tick and verification</h3>

<p>The green tick is Meta's verified badge. Installing the Business App does not turn it on, and connecting the API does not add it. Meta decides, usually for a business people already recognise, after checking the name and the papers. A neighbourhood shop can sell without a green tick. Customers still see your profile, catalogue, and replies. The display name is separate: use the name on your board and your bill. Leave verification with Meta.</p>

<h2>Signs you have outgrown the App</h2>

<p>Stay on the app while one person can still answer. Move when the phone itself is the problem.</p>

<ul>
  <li>Two people need to answer at once, and there is only one phone.</li>
  <li>Chats wait while you pack, deliver, or close for the night.</li>
  <li>You type the same price, stock line, and delivery rule many times a day.</li>
  <li>Orders live in one person's WhatsApp, so nobody else can see them.</li>
  <li>You want a catalogue, a cart, and a payment link without retyping each one.</li>
  <li>You want a delivery update to leave from the system, not from memory.</li>
</ul>

<h2>How to move to the API</h2>

<p>Keep the number customers already save, when that number can be registered. A new number means asking people to save it again.</p>

<ol>
  <li><strong>Open a Meta Business account</strong> if you do not have one. Use the trading name that matches the shop, and name the person who may manage the account.</li>
  <li><strong>Choose the phone number.</strong> It must receive a code by SMS or a call. If it is already on the Business App, confirm with your provider before you remove anything. Some businesses can keep the app beside the API. Others register the number on the API and stop using the app on that number. Keep a copy of chats you still need.</li>
  <li><strong>Set the display name</strong> customers expect. Meta reviews it. A name that matches the board outside the shop is clearer than a slogan.</li>
  <li><strong>Connect through a provider.</strong> The Cloud API is the pipe. The provider gives you the inbox, the bot, and the template screen. Talk AI Pilot does this on the official WhatsApp Cloud API. Ask for that setup on the <a href="<?= site_url('contact') ?>">contact page</a>.</li>
  <li><strong>Write a few templates.</strong> Keep them factual: order received, payment received, out for delivery, shop closed today. Meta reviews the wording. During an open chat, the bot can still answer in normal words.</li>
  <li><strong>Add the facts the bot will repeat:</strong> product name, price, stock, delivery area, and hours. Message the number yourself before you print it on the bill.</li>
</ol>

<h2>Can I keep my existing WhatsApp Business number?</h2>

<p>For some businesses, yes. Meta offers a setup called <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/onboarding-business-app-users">WhatsApp Business app coexistence</a>. When an eligible number is connected through a compatible onboarding flow, you can continue one-to-one conversations on the Business App while also using the Cloud API. Customers do not need to save a new number.</p>

<p>Before changing your shop number, check these four things with your provider:</p>

<ul>
  <li><strong>Eligibility:</strong> ask whether your existing number and account can use coexistence, and whether your provider supports the required setup.</li>
  <li><strong>Chat history:</strong> recent individual conversations can be synchronized if you permit it. Group conversations are not imported into the API. Keep your own records of orders you still need.</li>
  <li><strong>App features:</strong> Meta changes some features after connection. For example, existing app broadcast lists become read-only, and linked devices may need to be connected again.</li>
  <li><strong>Charges:</strong> messages you send from the Business App remain separate from messages sent through the API. Check the applicable Meta API rates before enabling automation.</li>
</ul>

<p>Do not delete your existing WhatsApp account or disconnect your number before checking the setup. If keeping the same number matters to your boutique, bakery or shop, <a href="<?= site_url('contact') ?>">request a demo and ask about eligibility</a> before making a change.</p>

<h2>Where an AI sales chatbot fits</h2>

<p>Talk AI Pilot is a WhatsApp AI sales chatbot on that API connection. The <a href="<?= site_url('platform') ?>">platform page</a> shows how the pieces fit. On an open chat it can:</p>

<ul>
  <li>Answer questions you already reply to every day, in English, Tamil, Tanglish, or Hindi.</li>
  <li>Show a product from your catalogue with the price and whether it is in stock.</li>
  <li>Keep a cart in the thread and send a Razorpay payment link for UPI.</li>
  <li>Send a follow-up you prepared, such as a PDF invoice or a delivery update. After the open chat ends, that note uses an approved template.</li>
  <li>Hand the chat to a person for a custom request, a complaint, or anything your notes do not cover. The person sees what was already said.</li>
</ul>

<p>If the bot does not know today's price, it should hand the chat over, not guess. Start with the ten products you sell most. The <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">small-business guide</a> sets out that first week, and the <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">orders and UPI guide</a> covers the payment link and the invoice.</p>

<h2>What you pay</h2>

<p>Meta generally charges for delivered business messages, rather than charging for each conversation. The message category (such as marketing, utility, authentication or service) and the recipient's country determine the rate. Free allowances may apply, and messages powered by Meta Business Agent have token-based charges. Check <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing">Meta's current WhatsApp pricing</a> before connecting your number and as message volume grows.</p>

<p>The inbox and the bot are a separate bill. Talk AI Pilot's plans are on the <a href="<?= site_url('pricing') ?>">pricing page</a>. Meta messaging and applicable AI usage charges are separate from the software subscription.</p>

<h2>A sensible order</h2>

<p>If you are the only person on the phone and the chats are few, learn the Business App first. When the signs above show up, register the number on the API, set a clear display name, and add a few templates. Automate only questions that already have a written answer, and leave complaints and custom work with a person. To walk through that on your number, WhatsApp or call <a href="tel:+917598933686">+91 75989 33686</a>, or <a href="<?= site_url('contact') ?>">book a demo</a>. You can also message <a href="https://wa.me/917598933686">wa.me/917598933686</a>.</p>
