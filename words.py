# Writes lang/<l>/t.php of Friends out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'menu': ('Invite friends', 'دعوة الأصدقاء', 'Freunde einladen', 'Invitar amigos', 'Inviter des amis', 'Пригласить друзей', '邀请朋友'),
'invited': ('Invitation', 'دعوة', 'Einladung', 'Invitación', 'Invitation', 'Приглашение', '邀请'),
'invites': (':name invites you', 'لديك دعوة من :name', ':name lädt dich ein', ':name te invita', ':name t’invite', ':name приглашает вас', ':name 邀请您'),
'invites_you': ('A friend invites you', 'لديك دعوة من صديق', 'Jemand lädt dich ein', 'Un amigo te invita', 'Un ami t’invite', 'Вас приглашает друг', '朋友邀请您'),
'friend_gets': ('You get :percent% of your first bill back as credit.', 'تسترد :percent% من فاتورتك الأولى كرصيد.', 'Du bekommst :percent% deiner ersten Rechnung als Guthaben zurück.', 'Recuperas el :percent% de tu primera factura como saldo.', 'Tu récupères :percent% de ta première facture en crédit.', 'Вы получите :percent% первого счёта обратно на баланс.', '首张账单的 :percent% 将作为余额返还给您。'),
'friend_when': ('Days after you paid: :days.', 'بعد الدفع بعدد أيام: :days.', 'Tage nach dem Bezahlen: :days.', 'Días después de pagar: :days.', 'Jours après le paiement : :days.', 'Дней после оплаты: :days.', '付款后天数：:days。'),
'friend_plain': ('See what :shop has for you.', 'شاهد ما لدى :shop لك.', 'Sieh dir an, was :shop für dich hat.', 'Mira lo que :shop tiene para ti.', 'Regarde ce que :shop a pour toi.', 'Посмотрите, что есть у :shop.', '看看 :shop 有什么适合您。'),
'only_new': ('Invitations are for new accounts. You have one already.', 'الدعوات للحسابات الجديدة، ولديك حساب بالفعل.', 'Einladungen sind für neue Konten. Du hast schon eines.', 'Las invitaciones son para cuentas nuevas. Tú ya tienes una.', 'Les invitations sont pour les nouveaux comptes. Tu en as déjà un.', 'Приглашения для новых аккаунтов. У вас он уже есть.', '邀请仅适用于新账户，您已经有账户了。'),
'yes': ('Accept and make an account', 'قبول وإنشاء حساب', 'Annehmen und Konto anlegen', 'Aceptar y crear una cuenta', 'Accepter et créer un compte', 'Принять и создать аккаунт', '接受并创建账户'),
'look': ('Look around first', 'تصفح أولاً', 'Erst umsehen', 'Mirar primero', 'Regarder d’abord', 'Сначала осмотреться', '先看看'),
'cookie': ('When you accept, your browser remembers it with a cookie. Days: :days.', 'عند القبول يتذكر متصفحك ذلك عبر ملف تعريف ارتباط. عدد الأيام: :days.', 'Wenn du annimmst, merkt sich dein Browser das mit einem Cookie. Tage: :days.', 'Si aceptas, tu navegador lo recuerda con una cookie. Días: :days.', 'Si tu acceptes, ton navigateur s’en souvient avec un cookie. Jours : :days.', 'Если вы примете, браузер запомнит это в cookie. Дней: :days.', '接受后，浏览器会用 Cookie 记住。天数：:days。'),
'link': ('Your link', 'رابطك', 'Dein Link', 'Tu enlace', 'Ton lien', 'Ваша ссылка', '您的链接'),
'you_get': ('You get :percent% of what a friend pays, as credit. For bills of each friend: :bills.', 'تحصل على :percent% مما يدفعه الصديق كرصيد. عدد الفواتير لكل صديق: :bills.', 'Du bekommst :percent% von dem, was ein Freund zahlt, als Guthaben. Rechnungen je Freund: :bills.', 'Recibes el :percent% de lo que paga un amigo, como saldo. Facturas por amigo: :bills.', 'Tu reçois :percent% de ce que paie un ami, en crédit. Factures par ami : :bills.', 'Вы получаете :percent% от оплаты друга на баланс. Счетов на каждого друга: :bills.', '朋友付款的 :percent% 将作为余额给您。每位朋友的账单数：:bills。'),
'you_get_all': ('You get :percent% of everything a friend pays, as credit.', 'تحصل على :percent% من كل ما يدفعه الصديق كرصيد.', 'Du bekommst :percent% von allem, was ein Freund zahlt, als Guthaben.', 'Recibes el :percent% de todo lo que paga un amigo, como saldo.', 'Tu reçois :percent% de tout ce que paie un ami, en crédit.', 'Вы получаете :percent% от всех оплат друга на баланс.', '朋友每次付款的 :percent% 都将作为余额给您。'),
'they_get': ('Your friend gets :percent% of the first bill back.', 'ويسترد صديقك :percent% من الفاتورة الأولى.', 'Dein Freund bekommt :percent% der ersten Rechnung zurück.', 'Tu amigo recupera el :percent% de la primera factura.', 'Ton ami récupère :percent% de la première facture.', 'Друг получит обратно :percent% первого счёта.', '您的朋友可获返首张账单的 :percent%。'),
'copy': ('Copy', 'نسخ', 'Kopieren', 'Copiar', 'Copier', 'Копировать', '复制'),
'copied': ('Copied', 'تم النسخ', 'Kopiert', 'Copiado', 'Copié', 'Скопировано', '已复制'),
'name': ('Name your friends see', 'الاسم الذي يراه أصدقاؤك', 'Name, den deine Freunde sehen', 'Nombre que ven tus amigos', 'Nom que voient tes amis', 'Имя, которое видят друзья', '朋友看到的名称'),
'name_about': ('Empty: no name is shown.', 'إن تُرك فارغاً فلن يظهر اسم.', 'Leer: Es wird kein Name gezeigt.', 'Vacío: no se muestra ningún nombre.', 'Vide : aucun nom n’est affiché.', 'Пусто: имя не показывается.', '留空则不显示名称。'),
'save': ('Save', 'حفظ', 'Speichern', 'Guardar', 'Enregistrer', 'Сохранить', '保存'),
'saved': ('Saved.', 'تم الحفظ.', 'Gespeichert.', 'Guardado.', 'Enregistré.', 'Сохранено.', '已保存。'),
'off': ('Your link is turned off. Write to us if you do not know why.', 'رابطك متوقف. راسلنا إن كنت لا تعرف السبب.', 'Dein Link ist ausgeschaltet. Schreib uns, wenn du nicht weißt, warum.', 'Tu enlace está desactivado. Escríbenos si no sabes por qué.', 'Ton lien est désactivé. Écris-nous si tu ne sais pas pourquoi.', 'Ваша ссылка отключена. Напишите нам, если не знаете почему.', '您的链接已停用。如不清楚原因，请联系我们。'),
'earned': ('What it brought', 'ما حصلت عليه', 'Was es gebracht hat', 'Lo que ha dado', 'Ce que cela a rapporté', 'Что это принесло', '获得的奖励'),
'nothing_yet': ('Nothing yet. Send your link to somebody you play with.', 'لا شيء بعد. أرسل رابطك إلى من تلعب معه.', 'Noch nichts. Schick deinen Link jemandem, mit dem du spielst.', 'Nada todavía. Envía tu enlace a alguien con quien juegas.', 'Rien encore. Envoie ton lien à quelqu’un avec qui tu joues.', 'Пока ничего. Отправьте ссылку тому, с кем играете.', '还没有。把链接发给一起玩的朋友吧。'),
'from_friend': ('A friend paid a bill', 'دفع صديق فاتورة', 'Ein Freund hat eine Rechnung bezahlt', 'Un amigo pagó una factura', 'Un ami a payé une facture', 'Друг оплатил счёт', '朋友支付了账单'),
'from_first': ('Your first bill', 'فاتورتك الأولى', 'Deine erste Rechnung', 'Tu primera factura', 'Ta première facture', 'Ваш первый счёт', '您的首张账单'),
'is_waiting': ('Comes on :day', 'يصل في :day', 'Kommt am :day', 'Llega el :day', 'Arrive le :day', 'Поступит :day', '将于 :day 到账'),
'is_look': ('We are looking at it', 'نراجعه الآن', 'Wir sehen es uns an', 'Lo estamos revisando', 'Nous vérifions', 'Мы проверяем', '我们正在查看'),
'is_ready': ('Yours to choose', 'بانتظار اختيارك', 'Du entscheidest', 'Tú decides', 'À toi de choisir', 'Решать вам', '由您决定'),
'is_asked': ('In a payout', 'ضمن طلب دفع', 'In einer Auszahlung', 'En un pago', 'Dans un versement', 'В выплате', '提现中'),
'is_given': ('Given as credit', 'أُضيف إلى رصيدك', 'Als Guthaben gegeben', 'Dado como saldo', 'Donné en crédit', 'Зачислено на баланс', '已作为余额发放'),
'is_paid': ('Paid out', 'تم دفعه', 'Ausgezahlt', 'Pagado', 'Versé', 'Выплачено', '已提现'),
'is_back': ('The bill was refunded', 'تم رد مبلغ الفاتورة', 'Die Rechnung wurde erstattet', 'La factura fue reembolsada', 'La facture a été remboursée', 'Счёт возвращён', '账单已退款'),
'is_refused': ('Not given', 'لم يُمنح', 'Nicht gegeben', 'No concedido', 'Non accordé', 'Не зачислено', '未发放'),
'visits': ('Visits', 'الزيارات', 'Besuche', 'Visitas', 'Visites', 'Посещения', '访问'),
'accounts': ('New accounts', 'حسابات جديدة', 'Neue Konten', 'Cuentas nuevas', 'Nouveaux comptes', 'Новые аккаунты', '新账户'),
'bought': ('Bought something', 'اشتروا شيئاً', 'Haben gekauft', 'Compraron algo', 'Ont acheté', 'Купили что-то', '已购买'),
'got': ('Earned', 'المكسب', 'Verdient', 'Ganado', 'Gagné', 'Заработано', '已获得'),
'amount': ('Amount', 'المبلغ', 'Betrag', 'Importe', 'Montant', 'Сумма', '金额'),
'to_credit': ('Take it as credit', 'تحويله إلى رصيد', 'Als Guthaben nehmen', 'Tomarlo como saldo', 'Le prendre en crédit', 'Взять на баланс', '转为余额'),
'is_credit': ('It is in your credit now.', 'أصبح ضمن رصيدك الآن.', 'Es ist jetzt in deinem Guthaben.', 'Ya está en tu saldo.', 'C’est maintenant dans ton crédit.', 'Теперь это на вашем балансе.', '已加入您的余额。'),
'where': ('Where should the money go?', 'إلى أين نرسل المال؟', 'Wohin soll das Geld?', '¿A dónde enviamos el dinero?', 'Où envoyer l’argent ?', 'Куда отправить деньги?', '款项发往哪里？'),
'where_about': ('We keep this only until it is paid. Least amount: :least.', 'نحتفظ بهذا فقط حتى يتم الدفع. أقل مبلغ: :least.', 'Wir behalten das nur, bis es bezahlt ist. Mindestbetrag: :least.', 'Lo guardamos solo hasta pagarlo. Importe mínimo: :least.', 'Nous le gardons seulement jusqu’au paiement. Montant minimum : :least.', 'Храним это только до выплаты. Минимальная сумма: :least.', '我们仅保留到付款完成。最低金额：:least。'),
'ask': ('Ask for the money', 'طلب المال', 'Auszahlung anfragen', 'Pedir el dinero', 'Demander l’argent', 'Запросить выплату', '申请提现'),
'asked_done': ('We got it. You see here when it was paid.', 'وصلنا طلبك. سترى هنا متى تم الدفع.', 'Ist da. Hier siehst du, wann bezahlt wurde.', 'Recibido. Aquí verás cuándo se pagó.', 'C’est reçu. Tu verras ici quand ce sera payé.', 'Получили. Здесь будет видно, когда выплатим.', '已收到。付款后会在此显示。'),
'payout_asked': ('Asked for', 'مطلوب', 'Angefragt', 'Pedido', 'Demandé', 'Запрошено', '已申请'),
'payout_paid': ('Paid', 'مدفوع', 'Bezahlt', 'Pagado', 'Payé', 'Выплачено', '已支付'),
'payout_refused': ('Not paid', 'لم يُدفع', 'Nicht bezahlt', 'No pagado', 'Non payé', 'Не выплачено', '未支付'),
'no_partner': ('Only partners can ask for money.', 'يمكن للشركاء فقط طلب المال.', 'Nur Partner können Geld anfragen.', 'Solo los socios pueden pedir dinero.', 'Seuls les partenaires peuvent demander de l’argent.', 'Запрашивать деньги могут только партнёры.', '只有合作伙伴可以申请提现。'),
'nothing': ('There is nothing to choose about now.', 'لا يوجد ما تختاره الآن.', 'Gerade gibt es nichts zu entscheiden.', 'Ahora no hay nada que decidir.', 'Il n’y a rien à choisir pour l’instant.', 'Сейчас выбирать нечего.', '目前没有可选择的金额。'),
'too_little': ('This is less than the least amount.', 'هذا أقل من الحد الأدنى.', 'Das ist weniger als der Mindestbetrag.', 'Es menos que el importe mínimo.', 'C’est moins que le montant minimum.', 'Это меньше минимальной суммы.', '低于最低金额。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentFriends/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
