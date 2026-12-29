<p>In Tamil Nadu, a customer often starts a WhatsApp chat in Tamil, switches to Tanglish in the next line, and types a product name in English. Tanglish is Tamil written with English letters. "Indha colour iruka?" and "size M available ah?" are normal messages, not mistakes. A bot that only understands a formal sentence will miss the sale.</p>

<p>A Tamil WhatsApp chatbot should follow that mix. Talk AI Pilot replies in Tamil, Tanglish, English, and Hindi on the official WhatsApp Cloud API. It can show a product with price and stock, take a cart and an order, send a Razorpay UPI payment link, share a PDF invoice, send a delivery update, and hand the chat to a person. Only WhatsApp is live. This guide is for shop owners who sell to people in Tamil Nadu and to Tamil-speaking customers elsewhere.</p>

<h2>Why both Tamil script and Tanglish matter</h2>

<p>Some customers type in Tamil script because that is how they write to family. Others use Tanglish because it is faster on a phone keyboard, or because they learned to chat that way. Younger buyers often mix both in one thread. A shop that answers only in stiff English feels distant. A shop that answers only in perfect literary Tamil can also feel distant if the customer wrote "rate enna".</p>

<p>You do not have to pick one. The same business number can reply in the style the customer used. If they write Tamil script, reply in Tamil script. If they write Tanglish, a Tanglish reply is easier to read than a sudden block of formal Tamil. If they write English, answer in clear English. Hindi is there for the customer who uses it. You do not need a second WhatsApp number for each language.</p>

<h2>How people actually ask to buy</h2>

<p>These are examples of wording, not messages from a real named customer. Train the bot on patterns like these.</p>

<ul>
  <li>Tamil script asking if a colour is available, and what it costs.</li>
  <li>Tanglish such as "indha colour iruka" or "size M available ah".</li>
  <li>A photo of a product with the single word "rate".</li>
  <li>A mix: the brand name in English, the question in Tamil.</li>
  <li>"Cash on delivery ah?" or a question about UPI.</li>
  <li>A pin code and the question "delivery aaguma?"</li>
</ul>

<p>The bot should treat these as purchase questions, not as errors. It should answer the availability, the price, and the next step. A reply that says "please rephrase your query" is how you lose a buyer who was ready to pay.</p>

<p>Keep your saved answers short. One or two sentences, then the product, then the question you still need. Long paragraphs are hard to read on WhatsApp in any language.</p>

<h2>What to say in Tamil, and what to leave in English</h2>

<p>Explain the shop in the customer's language. Keep the identity of the product stable.</p>

<h3>Leave these as printed</h3>

<ul>
  <li>Brand names and model numbers.</li>
  <li>Sizes such as M, L, 32, or 500 ml.</li>
  <li>Colour names that are on the tag, if changing them would confuse the packer.</li>
  <li>The price in digits. ₹1,450 is clearer than a price written out in words.</li>
</ul>

<h3>Say these in Tamil or Tanglish</h3>

<ul>
  <li>Whether it is in stock.</li>
  <li>How to order and how many they want.</li>
  <li>Delivery area and delivery charge.</li>
  <li>Shop hours.</li>
  <li>How to pay, including that a UPI link is coming.</li>
  <li>That a person can join the chat if they want.</li>
</ul>

<p>If you sell cloth, the packer needs the same colour word the customer confirmed. If the bot translates "maroon" into a Tamil word your staff do not use, the wrong piece gets packed. Pick one word for each colour, use it on the shelf and in the bot, and stick to it.</p>

<h2>Orders and UPI still work in a Tamil chat</h2>

<p>Language does not change the order. The customer can still see the product, the price, and the stock, add it to a cart, and pay.</p>

<p>The payment link is a Razorpay link in the chat. The customer pays by UPI in GPay, PhonePe, or Paytm, or by another method on that page. The link itself is not a Tamil sentence. The message around it should be. Say the amount and the items in Tamil or Tanglish, then send the link. After payment, the PDF invoice can go in the same thread. A delivery update can follow in the same language the customer was using.</p>

<p>Test this in Tanglish, not only in formal Tamil. Send "indha item iruka, UPI la pay pannalama?" from your own phone. You should get stock, price, and a path to the payment link. Then ask for a person and confirm the handoff. The <a href="<?= site_url('blog/whatsapp-orders-and-upi-payments') ?>">guide to WhatsApp orders and UPI payments</a> walks through the cart, the link, the invoice, and the delivery note in more detail. The steps are the same when the conversation is in Tamil.</p>

<h2>Write the bot's Tamil the way the shop speaks</h2>

<p>Do not paste a translation that nobody in the shop would say. Sit with the person who already answers WhatsApp and write twenty real answers.</p>

<ul>
  <li>Greeting, and the question you ask first.</li>
  <li>In stock, and out of stock.</li>
  <li>Price, including delivery if you charge it.</li>
  <li>How to pay by UPI.</li>
  <li>Which areas you deliver to.</li>
  <li>Shop hours, including the weekly holiday.</li>
  <li>What you need for a custom or urgent order.</li>
  <li>The line you use when a person must take over.</li>
</ul>

<p>Read each line aloud. If it sounds like a government notice, shorten it. Customers in a hurry skim. Put the fact in the first line. "In stock. ₹890. Shall I send the UPI link?" is a better shape than a paragraph that reaches the price at the end.</p>

<p>Add the Tanglish version next to the Tamil version for the questions you see most. You are not writing two shops. You are writing the same answer in the two ways people type.</p>

<h2>When a Tamil-speaking person should take over</h2>

<p>The bot can handle the repeated sale. A person should join when the Tamil gets specific or emotional.</p>

<ul>
  <li>The customer asks for a person, in any language.</li>
  <li>The request is custom: a blouse measurement, a name to be printed, a mix that is not on the list.</li>
  <li>There is a complaint, a wrong item, or a refund.</li>
  <li>The customer is explaining a problem in a long voice of text that the bot would only half follow.</li>
  <li>A festival order has a deadline and a mistake would be costly.</li>
</ul>

<p>The person who takes over should be able to continue in Tamil or Tanglish. Handing a Tamil chat to someone who then replies only in English makes the customer repeat themselves. They should see the products and the messages already on the thread.</p>

<p>Set the hours clearly. If nobody reads Tamil chats after 8 pm, the bot should say when you will reply, in Tamil or Tanglish, instead of promising "someone will join now".</p>

<h2>One number for the whole counter</h2>

<p>Put the same WhatsApp number on the bill, the Google profile, and the packing slip. Tell customers they can write in Tamil or Tanglish. You do not need a poster that explains chatbots. "Message us for price, stock, and UPI payment" is enough, and you can print that line in Tamil beside it.</p>

<p>Connect the number on the official WhatsApp Cloud API, add the products with price and stock, and load the twenty answers. Plans are ₹999, ₹2,999, and ₹5,999 per month, listed on the <a href="<?= site_url('pricing') ?>">pricing page</a>. The <a href="<?= site_url('platform') ?>">platform page</a> shows the catalogue, cart, payment link, invoice, and handoff. The <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">small-business guide</a> covers the first week of setup if you want the wider picture before the language details.</p>

<p>Book a demo on the <a href="<?= site_url('contact') ?>">contact page</a> if you want to try your own product list in Tamil and Tanglish. You can also WhatsApp or call +91 75989 33686.</p>
