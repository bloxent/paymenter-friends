# Friends for Paymenter

Customers invite friends, and both get something. By Bloxent, part of Zrzur.

<!-- cover -->
![Friends for Paymenter: people who like you bring their friends](art/cover.png)
<!-- /cover -->

- **A link for everybody**, under *Invite friends* in their account. The invitation has a page of its own that says who invites and what the friend gets.
- **Both sides get credit**: a part of what the friend paid, and a part of the first bill for the friend. You set how much and for how many bills.
- **Steps that rise.** From as many friends as you say there is a higher part of each bill, a gift once, or both. A bar in the account shows the way to the next one.
- **Only real money counts**, never credit, and only after the days in which you take money back. With a refund goes what it brought.
- **A link with a name.** When you allow it, customers choose the end of their link themselves.
- **Partners** (people with a channel, clans, sites) get terms and a link of their own, and can ask for money instead of credit. You send it yourself and mark it as paid.
- **One person twice?** When both sides used the same internet connection, nothing is given before one of your team looked at it. A family is let through with one press, for good.
- **No cookie without a yes.** It is set when somebody presses the button of the invitation, and goes when the account is made.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### A link to share

A name of one's own, what it brought, and when the money comes.

![The page to invite friends](art/page.webp)

### Steps that rise

A higher part or a gift, from as many friends as you say.

![The list of steps](art/steps.webp)

### Links and partners

Own terms for partners, the same for everybody else.

![The list of links](art/links.webp)

### Look before you pay

What looks like one person twice waits for you.

![What the links brought](art/earned.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install friends` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentFriends`.
2. Turn on **Friends** and look through the settings. Allow credit in the settings of Paymenter too.
3. For partners set the least amount to pay out, then make their link under *Friends*, *Links and partners*.

Turn off *Affiliates* of Paymenter itself, or two rewards are given for one bill. Tried with Paymenter 1.6.3.

## Good to know

- A friend counts for the steps when the days of a refund are over. When friends take their money back, a gift they led to goes too. Links with a percent of their own have no steps.
- An invitation is for new accounts. The first one that made the account counts.
- The part is taken of the money that came in, with tax.
- When a bill is refunded after the credit was spent, the credit goes down to zero, never below. Money you paid out already is not asked back.
- What a partner writes about where the money goes is kept unreadable in the database, seen only by those who may pay, and deleted when it is settled.
- People who invite see numbers and amounts, never who their friends are.
- Marking a payout sends nothing. Tax on money you pay to partners is up to you and them.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
