<p>Many small businesses in India already sell on WhatsApp. A customer sends a photo of a saree, asks whether a spare part is in stock, or wants to know if you deliver to their area. If you are packing an order, riding to the market, or closed for the night, that message waits. Some people wait with you. Many message the next shop.</p>

<p>A WhatsApp chatbot is a helper on your business number. It answers the questions you repeat every day, shows a product with its price and stock, builds a cart, and sends a UPI payment link. When a question needs a person, it hands the chat to you with the earlier messages still visible. Talk AI Pilot does this on the official WhatsApp Cloud API. Only WhatsApp is live, so this guide stays on WhatsApp and does not treat other apps as part of the product you can switch on today.</p>

<h2>What a small shop should let the bot handle</h2>

<p>Start with the messages that follow a pattern. You already know them, because you type the same reply before lunch and again after lunch.</p>

<ul>
  <li>Is this in stock, and in which size or colour?</li>
  <li>What is the price, and is delivery extra?</li>
  <li>Do you deliver to this pin code?</li>
  <li>What time do you open, and are you open on Sunday?</li>
  <li>How do I pay, and can I pay by UPI?</li>
</ul>

<p>Those questions are a good fit for a bot if the facts are written down. The customer stays inside WhatsApp. They do not have to install another app or fill a long form on a website they may never open.</p>

<p>Leave the unusual work to a person. A custom blouse measurement, a complaint about a torn parcel, a wholesale price for fifty boxes, or anything that needs a judgement should come to you. The useful bot is the one that notices those moments and steps aside. You then see what was already said, so the customer does not start again from "hello".</p>

<h2>Use the official WhatsApp Cloud API</h2>

<p>Talk AI Pilot connects through the official WhatsApp Cloud API. That is WhatsApp's own business platform. It is different from a tool that drives a personal phone by scanning a screen and pretending to be the WhatsApp app.</p>

<p>Your customers message the business number you already print on the bill, the packing slip, and the board outside the shop. The bot reads the message, checks the catalogue you connected, and replies in the same chat.</p>

<p>On the Cloud API, you can answer a customer's message without a template for 24 hours after their most recent message. To start a conversation or send a message outside that window, use an approved template for its intended purpose. Before sending follow-ups, make sure the customer has provided their number or username and agreed to receive those messages. An earlier enquiry alone is not permission for future promotions.</p>

<h3>How to collect WhatsApp opt-in for order updates and offers</h3>

<p>At checkout or when someone asks for delivery details, explain what messages they can expect. For example, a bakery can ask, "Would you like order and pickup updates on WhatsApp from our bakery?" Ask separately if the customer wants occasional offers. Keep a record of the choice, when it was made and how it was obtained. Do not add numbers from public directories or purchased lists to a broadcast. If someone asks to stop receiving messages, honour that request. For automated chats, give customers a clear way to reach a person when they need help. See the <a href="https://business.whatsapp.com/policy">official WhatsApp Business Messaging Policy</a>.</p>

<p>The <a href="<?= site_url('platform') ?>">platform page</a> describes catalogue replies, carts, payment links, invoices, and handoff.</p>

<p>For a more specific workflow, see <a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">WhatsApp automation for boutiques and saree shops</a> or <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">WhatsApp automation for bakeries and home bakers</a>. Both include an illustrative enquiry and a direct demo link.</p>

<h2>From the first message to a paid order</h2>

<p>Here is a sequence you can copy. It is a pattern, not a story about a named shop.</p>

<ol>
  <li>The customer says hello, or sends a short request such as "red silk saree price".</li>
  <li>The bot asks one useful question if it needs it: colour, size, or quantity. It does not run a long quiz.</li>
  <li>It shows the product with the price and whether it is in stock.</li>
  <li>The customer adds it to a cart and can add another item in the same chat.</li>
  <li>The bot confirms the list, the amount, and where it should be delivered.</li>
  <li>It sends a Razorpay payment link. The customer pays by UPI in GPay, PhonePe, or Paytm, or by another method the link supports.</li>
  <li>After payment, the bot can send a PDF invoice in the chat.</li>
  <li>When the parcel moves, it can send a delivery update.</li>
</ol>

<p>You can open that thread at any time. If the customer types that they want a person, the bot stops and alerts your team. The steps for payment, invoices, and delivery are covered in more detail in the guide on <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">taking orders and UPI payments on WhatsApp</a>.</p>

<h2>English, Tamil, Tanglish, and Hindi</h2>

<p>Customers do not write in one tidy language. A buyer in Chennai may type Tamil. The next line may be Tanglish, which is Tamil words typed in English letters, such as "indha colour iruka". A buyer elsewhere may write Hindi or plain English. Talk AI Pilot replies in English, Tamil, Tanglish, and Hindi.</p>

<p>You do not need a separate WhatsApp number for each language. The same chat can follow the wording the customer used. If most of your buyers are in Tamil Nadu, read the guide to a <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Tamil WhatsApp chatbot</a>. It explains Tanglish, product names that should stay as they are printed on the label, and when a Tamil-speaking person should take the chat.</p>

<h2>What to prepare before you switch it on</h2>

<p>You do not need a perfect website. You do need facts a stranger could use at the counter.</p>

<h3>Products, prices, and stock</h3>

<p>Write the name, the price, and whether the item is in stock. Add a photo if you have one. If a price changes often, decide who updates it and how often. A bot that quotes yesterday's price creates an argument you then have to finish by hand.</p>

<h3>Shop rules</h3>

<p>Write the delivery areas, the delivery charge, the shop hours, and what you do if a customer wants to return something. Use the same words you would say in the shop. Short answers are better than a policy document nobody will read on a phone.</p>

<h3>Payment</h3>

<p>Connect Razorpay so the bot can send a UPI payment link. The money follows your Razorpay account. The bot sends the link and can record that the payment came through. It does not replace the person who checks the books at the end of the day.</p>

<h3>Who takes over</h3>

<p>Decide who receives a chat when the bot hands it over, and during which hours. A handoff at 11 pm only helps if someone is there, or if the bot tells the customer you will reply in the morning. Name one person as the default so messages do not sit in a group that nobody opens.</p>

<h3>The questions you are tired of typing</h3>

<p>List about twenty questions you answer every week. Put the short answer next to each one. That list is the bot's briefing. Add a new line whenever you notice the bot giving a vague reply. That is normal in the first week. The bot gets better when the list gets more specific, not when the welcome message gets longer.</p>

<h2>What the plans cost</h2>

<p>Talk AI Pilot has three monthly plans: ₹999, ₹2,999, and ₹5,999. The comparison sits on the <a href="<?= site_url('pricing') ?>">pricing page</a>. A single counter that wants answers, a catalogue, and payment links is a different job from a team that needs several people watching the same inbox. Choose from the work you actually do this month. You can move later.</p>

<p>Meta WhatsApp messaging and applicable AI usage charges are separate from the software plan. Check <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing">Meta's current pricing</a> for message categories, recipient countries and free allowances before connecting your number.</p>

<h2>A practical first week</h2>

<p>Do not try to automate the whole business on the first day. A small start is easier to correct.</p>

<ol>
  <li>Connect the business number on the official WhatsApp Cloud API.</li>
  <li>Add your ten best-selling products with price and stock.</li>
  <li>Write the answers for delivery, hours, and payment.</li>
  <li>Turn on the payment link for those products only.</li>
  <li>Tell the bot when to hand the chat to a person.</li>
  <li>Message the number yourself ten times. Include one note in Tanglish or Hindi if your customers write that way.</li>
  <li>Fix any reply that was too vague. Then put the number where customers already look: the bill, the packing slip, and the shop board.</li>
</ol>

<p>After a week, read the chats the bot could not finish and add those answers. Book a demo on the <a href="<?= site_url('contact') ?>">contact page</a> if you want help with the first catalogue.</p>
