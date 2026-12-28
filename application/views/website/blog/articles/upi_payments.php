<p>A WhatsApp order is already how many Indian shops sell. The customer asks the price, you type it, they say "ok send", and then someone has to share a UPI ID, check the phone for the credit, and write the bill. The slow part is not the product. The slow part is the back and forth after the customer has already decided.</p>

<p>A WhatsApp order bot can do that middle stretch for you. It shows the item with the price and stock, keeps a cart in the chat, sends a Razorpay payment link for UPI, and can follow with a PDF invoice and a delivery update. Talk AI Pilot does this on the official WhatsApp Cloud API. This article is only about WhatsApp. Other channels are not live in the product.</p>

<h2>Show the product before you ask for money</h2>

<p>People pay faster when they can see what they are buying. The bot should send the product name, the price, and whether it is in stock before it talks about payment. If there are sizes or colours, it should ask for the one detail it still needs, not a list of ten questions.</p>

<p>Stock matters as much as price. If the item is gone, say so and offer what you do have. A payment link for something you cannot pack creates a refund and an angry chat. Update stock when you receive goods and when you sell the last piece. If you cannot update it every hour, at least update it at the start of the day and tell the bot to hand over when the customer wants the last unit of something popular.</p>

<p>Keep the product name the same as the label on the packet or the tag on the cloth. Customers search with that name. Translating a brand name into another language often makes the reply harder to trust. You can explain the item in English, Tamil, Tanglish, or Hindi around the original name.</p>

<h2>Build the cart inside the chat</h2>

<p>A cart is just a list the customer can see and change. On WhatsApp it should stay in the same thread.</p>

<ol>
  <li>The customer picks an item.</li>
  <li>The bot confirms the quantity and the price.</li>
  <li>The customer adds another item, or says that is all.</li>
  <li>The bot shows the full list, the item total, and any delivery charge you configured.</li>
  <li>The customer confirms the address.</li>
</ol>

<p>Ask for the address only when the order is real. Asking for a pin code in the first message feels like a form. Asking for it after the customer has chosen the goods feels like a shopkeeper writing a bill.</p>

<p>Write your delivery rule in one sentence the bot can repeat. For example, you might deliver inside the city for a fixed charge and refuse outside it. Put that sentence in the bot's notes. If a pin code is outside the area, the bot should say so and hand the chat to a person only if you sometimes make an exception. Do not leave the bot to invent a delivery charge.</p>

<h2>Send a UPI payment link, not a typed UPI ID</h2>

<p>A typed UPI ID works, but it is easy to mistype and hard to match to an order. A payment link is clearer. Talk AI Pilot sends a Razorpay link in the WhatsApp chat. The customer opens it and pays by UPI in GPay, PhonePe, or Paytm, or by another method the link offers, such as a card.</p>

<p>The money is collected through your Razorpay account. The bot does not hold the funds. After the payment succeeds, the order can be marked paid and the chat can continue with the invoice. If the payment fails or the customer closes the page, the thread is still there. They can ask for the link again without starting a new order from zero.</p>

<p>A few shop rules make the link safer:</p>

<ul>
  <li>The amount on the link must match the cart the customer just confirmed. Do not round it in your head and type a different number.</li>
  <li>Say what the link is for, in the same message: the items and the total.</li>
  <li>If you add a delivery charge, show it as its own line before the link goes out.</li>
  <li>Check the status of the first link before creating another for the same order. Reuse an active link where appropriate; two active links can lead to duplicate payment.</li>
</ul>

<p>Put the link in the WhatsApp chat, on the phone the customer is already holding, rather than in an email they may not open.</p>

<h2>How to verify a WhatsApp UPI payment before packing the order</h2>

<p>Imagine a boutique has accepted an order for two kurtis at ₹350 each and ₹60 delivery. The ₹760 payment link has gone out, but the customer sends a screenshot saying they have paid. Before packing, open the payment provider's dashboard and match the order reference, amount and payment status. A screenshot or a message saying "paid" is not enough on its own.</p>

<ul>
  <li><strong>Waiting for payment:</strong> keep the order pending until the provider confirms it. If the customer says they paid but there is no confirmation, check the existing link before asking them to pay again.</li>
  <li><strong>Paid in full:</strong> match the confirmed ₹760 against the order, record the payment reference and send the order confirmation.</li>
  <li><strong>Partially paid:</strong> record the amount received and the balance separately. Razorpay supports partial payments on eligible Standard Payment Links, not its dedicated UPI Payment Links. Agree on the deposit rules for custom orders, rather than marking a deposit as full payment.</li>
  <li><strong>Expired or cancelled:</strong> check that the previous link cannot be used before generating a replacement.</li>
</ul>

<p>For an automated order flow, ask your provider how it verifies payment notifications from the gateway, handles repeated notifications without creating duplicate invoices, and checks the latest status if a notification is delayed. Then test the pending, successful and failed-payment scenarios before using the flow with real customers. Read <a href="https://razorpay.com/docs/payments/payment-links/states">Razorpay's payment link status guide</a> and its <a href="https://razorpay.com/docs/webhooks/validate-test">webhook verification and testing documentation</a> for the gateway-side details.</p>

<h2>Invoice and delivery update</h2>

<p>Once the payment is confirmed, send a PDF invoice in the same chat. The customer can keep it, and your staff can see that the bill matches the cart. Include the items, the amount, the date, and a simple order reference you can say aloud if they call.</p>

<p>When the goods leave the shop, send a short delivery update. "Packed", "out for delivery", and "delivered" are enough for most shops. If you use a courier, include the tracking detail you actually have. Do not promise a clock time you cannot keep.</p>

<p>These later messages are often sent as WhatsApp templates, because the customer may not still be in the middle of the conversation. Set the template text once, in simple language, and reuse it. A template that sounds like an advertisement gets ignored. A template that says the order number and the status gets saved.</p>

<h2>When a person should step in</h2>

<p>Automatic payment is for the standard order. A person should take the chat when:</p>

<ul>
  <li>The customer asks for a person, or sounds angry.</li>
  <li>The request is custom: a stitch, a mix of flavours, a size you do not list, a gift note that must be exact.</li>
  <li>The amount paid does not match the cart.</li>
  <li>The customer wants to change the address after paying.</li>
  <li>The question is about a refund or a damaged item.</li>
</ul>

<p>Handoff means the bot stops replying on that thread and your staff continue it. They should see the products, the amount, and the messages already exchanged. Ask the customer to repeat the order only when something is missing, not as a habit.</p>

<p>Decide the hours a person is available. Outside those hours, the bot can still take a standard paid order, and it should say when a person will read a special request. Silence after "we have handed this to the team" is worse than a clear "we will reply after 9:30 in the morning".</p>

<h2>A clean order flow you can test today</h2>

<p>Use your own phone as the customer. Run this test before you tell buyers the number is ready.</p>

<ol>
  <li>Ask for one real product by the name on the label.</li>
  <li>Check that the reply shows the current price and stock.</li>
  <li>Add a second product and remove the first. The cart should follow you.</li>
  <li>Give an address inside your delivery area, then one outside it.</li>
  <li>Start with the provider's test mode. After the flow is verified, you can choose a controlled live test using the payment method your customers normally use. Verify the paid amount and order reference before confirming the order.</li>
  <li>Confirm the PDF invoice arrives in the chat and the amount matches.</li>
  <li>Trigger a delivery update and read it as if you were the customer.</li>
  <li>Type that you want a person. The bot should stop, and someone on your team should see the thread.</li>
</ol>

<p>If any step is wrong, fix the catalogue or the rule before you advertise the number. A test order costs less than a week of confused customers.</p>

<p>The software plans are ₹999, ₹2,999, and ₹5,999 per month. See what each plan includes on the <a href="<?= site_url('pricing') ?>">pricing page</a>. The <a href="<?= site_url('platform') ?>">platform page</a> shows how catalogue, cart, payment link, invoice, and handoff fit together. For the wider setup, read the <a href="<?= site_url('blog/whatsapp-chatbot-for-small-business-india') ?>">practical guide for small businesses</a>. If your customers write in Tamil or Tanglish, use the <a href="<?= site_url('blog/tamil-whatsapp-chatbot') ?>">Tamil WhatsApp chatbot guide</a> as well. The payment link works in those languages the same way. The words around it change.</p>

<p>See the complete enquiry and order workflow for <a href="<?= site_url('whatsapp-chatbot-for-boutiques') ?>">boutiques and clothing shops</a> or the <a href="<?= site_url('whatsapp-chatbot-for-bakeries') ?>">custom cake enquiry flow for bakeries</a>.</p>

<p>To see the flow on your own products, book a demo on the <a href="<?= site_url('contact') ?>">contact page</a>, or WhatsApp or call +91 75989 33686.</p>
