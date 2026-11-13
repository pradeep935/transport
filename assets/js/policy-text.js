// Policy wording shown in the consent boxes. Drafted against Indian law (IT Act 2000, DPDP Act 2023,
// Aadhaar Act 2016, Motor Vehicles Act 1988, Consumer Protection Act 2019). Must be reviewed by counsel before launch.
(function () {
  const COMMS = {
    "Channels (SMS, Email, WhatsApp)": "If you agree, Wheeltrack may contact you on the mobile number and email address you verified, through SMS, email, WhatsApp and in-app notifications. Messages are sent only for the purposes listed below.",
    "Types of Messages": "Service messages (OTPs, account and verification updates, trip, load and payment alerts, safety notices) and, only if you opt in, product updates, offers and feedback requests. Transactional and legal messages that are necessary to run your account may be sent even if you decline promotional messages.",
    "How to Opt Out": "This consent is optional and not a condition for using the service. You can withdraw it at any time from your profile settings, by replying STOP, or by using the unsubscribe link. Withdrawing consent does not affect messages already sent. We follow the TRAI Telecom Commercial Communications Customer Preference Regulations and honour DND preferences."
  };
  window.WT_POLICY_TEXT = {
    terms: {
      "Introduction": "These Terms & Conditions form a legally binding agreement under the Indian Contract Act, 1872 and the Information Technology Act, 2000 between you and Wheeltrack (“we”, “us”) for use of the Wheeltrack driver app and website. By ticking the box you confirm that you have read and accepted them. Electronic acceptance is a valid acceptance under the IT Act, 2000.",
      "Eligibility & Registration": "You must be at least 18 years old, competent to contract under Indian law and hold a valid driving licence for the class of vehicle you drive. You must give true, current and complete information, keep your mobile number and email verified, and keep your password confidential. You are responsible for all activity under your account.",
      "Driver Responsibilities": "You must follow the Motor Vehicles Act, 1988, the Central Motor Vehicles Rules, 1989 and all traffic, road safety, permit, load and driving/rest-hour rules. Do not drive under the influence of alcohol or drugs, do not use the app while driving, and keep your licence, vehicle documents, insurance, PUC and fitness certificates valid. You must not submit forged or another person’s documents.",
      "Use of the Platform": "Wheeltrack is a technology platform that connects drivers, vehicle owners, transporters and shippers. Unless expressly stated, we are not an employer and do not carry goods. You must not misuse the platform, attempt unauthorised access, scrape data, impersonate others or use it for any unlawful purpose.",
      "Fees & Payments": "Applicable fees, commissions, taxes (including GST) and payment timelines are shown in the app before you commit to them and may be updated with prior notice. Payments are processed through RBI-authorised payment channels. Invoices are issued as required by law.",
      "Suspension & Termination": "You may stop using the service and close your account at any time. We may suspend or terminate access, after notice where practicable, for false information, document fraud, safety violations, legal requirement or breach of these Terms. Records may be retained as required by law.",
      "Limitation of Liability": "To the extent permitted by law, we are not liable for indirect or consequential loss, for acts of third parties, or for delays caused by events beyond our control. Nothing in these Terms excludes liability that cannot be excluded under Indian law, including your rights under the Consumer Protection Act, 2019.",
      "Governing Law & Disputes": "These Terms are governed by the laws of India. Disputes will first be raised through our grievance process; unresolved disputes are subject to the jurisdiction of the competent courts in India, without affecting any statutory forum available to you as a consumer.",
      "Contact Us": "For questions, complaints or notices, use the Call Us option in the app or website. Details of our Grievance Officer are given in the Privacy Policy."
    },
    privacy: {
      "Information We Collect": "Identity and contact details (name, mobile number, email, address, date of birth, photograph), driving licence and vehicle details, KYC and selfie data, device and usage data, and location data while you use trip or tracking features. We collect only what is needed for the purposes below.",
      "How We Use Your Information": "To create and verify your account, check eligibility, match you with loads and transporters, run tracking and safety features, process payments, prevent fraud, meet legal duties, send service messages and improve the service. We process personal data on the basis of your consent and for lawful purposes permitted by the Digital Personal Data Protection Act, 2023 (DPDP Act).",
      "Identity & Document Verification": "Your licence, RC, Aadhaar-based and selfie checks are verified with authorised government or licensed verification sources. Aadhaar is used only with your separate consent and in line with the Aadhaar Act, 2016; the full Aadhaar number is never stored on our servers in readable form.",
      "Sharing with Transporters & Partners": "We share relevant details only with the transporter, owner or shipper you work with, and with service providers (verification, payments, SMS/email, cloud hosting) who act on our instructions. We may disclose data to authorities when required by law. We do not sell your personal data.",
      "Data Retention": "We keep personal data only as long as needed for the purpose or as required by law (for example tax, accounting and audit rules), and then erase or anonymise it. You can ask us to erase data that is no longer needed.",
      "Your Rights": "Under the DPDP Act, 2023 you may access a summary of your data, correct or update it, ask for erasure, withdraw consent at any time, nominate another person to exercise your rights, and seek grievance redressal. You may complain to the Data Protection Board of India after you have used our grievance process.",
      "Security": "We use reasonable security safeguards such as encryption in transit, access controls and monitoring. In case of a personal data breach we will notify you and the Data Protection Board of India as required by law. No system is completely secure and you should keep your password and OTPs private.",
      "Grievance Officer & Contact": "As required by the IT Act, 2000 and the IT (Intermediary Guidelines) Rules, 2021 and the DPDP Act, 2023, complaints may be sent to our Grievance Officer through the Call Us option in the app or website. We acknowledge complaints within 24 hours and aim to resolve them within 15 days."
    },
    communication: COMMS,
    aadhaar: {
      "Purpose of Authentication": "You voluntarily agree to authenticate your identity using Aadhaar through an OTP sent to the mobile number linked with your Aadhaar, only to verify your identity and fill your verified details during registration.",
      "Information Received from UIDAI": "We receive only the details returned by the authorised verification provider/UIDAI for this purpose, such as name, date of birth, gender, address and photograph, along with the authentication result.",
      "Storage & Masking of Aadhaar Number": "We do not store your full Aadhaar number. Only a masked number (last 4 digits) and the verified details are kept, protected as required by the Aadhaar Act, 2016 and the Aadhaar (Authentication) Regulations. Your Aadhaar data is not used for any other purpose without your consent.",
      "Voluntary Consent & Alternatives": "Aadhaar authentication is voluntary. If you do not wish to use it you can verify your identity with an alternative accepted document such as your driving licence through the manual option. You may withdraw consent later, subject to records that law requires us to keep."
    },
    coTerms: {
      "Introduction": "These Terms & Conditions are a legally binding agreement under the Indian Contract Act, 1872 and the Information Technology Act, 2000 between the registering company (“Company”) and Wheeltrack (“we”). The person registering confirms they are authorised to bind the Company.",
      "Eligibility & Company Registration": "The Company must be a lawfully existing business in India and provide accurate details such as legal name, GSTIN, PAN, CIN/registration and address. You must keep these details current and not register on behalf of an entity you are not authorised to represent.",
      "Company & Representative Responsibilities": "The Company and its representatives must comply with all applicable laws, including the Motor Vehicles Act, 1988, GST law, labour and road-safety rules, and must engage only drivers and vehicles that hold valid licences, permits, insurance and fitness certificates.",
      "Driver Association & Vehicle Assignment": "Drivers and vehicles are linked to the Company only with their consent and the Company’s approval. The Company is responsible for the instructions it gives to associated drivers and for lawful payment of agreed charges to them.",
      "Use of the Platform": "Wheeltrack is a technology platform and not a carrier of goods unless expressly stated. The platform must not be misused, accessed without authority, or used for unlawful activity.",
      "Fees & Payments": "Fees, commissions, GST and payment timelines are displayed in the app before you commit and may change with prior notice. Payments are processed through RBI-authorised channels and tax invoices are issued as required by law.",
      "Suspension & Termination": "Either party may end the relationship at any time. We may suspend or terminate access for false information, document fraud, breach of these Terms or legal requirement, with notice where practicable. Records are retained as the law requires.",
      "Limitation of Liability": "To the extent permitted by law, we are not liable for indirect or consequential losses or for acts of third parties. Rights that cannot be excluded under Indian law remain unaffected.",
      "Governing Law & Disputes": "These Terms are governed by the laws of India. Disputes are first addressed through our grievance process and then are subject to the jurisdiction of the competent courts in India.",
      "Contact Us": "Use the Call Us option in the app or website for questions, complaints or legal notices."
    },
    coPrivacy: {
      "Information We Collect": "Company details (name, GSTIN, PAN, registration and address), documents you upload, representative contact and identity details, and usage and device data. We collect only what is needed for onboarding and operating your account.",
      "How We Use Your Information": "To verify the business, activate your account, manage driver and vehicle association, process payments, prevent fraud, meet legal obligations and send service messages. Personal data is processed on the basis of consent and lawful purposes under the Digital Personal Data Protection Act, 2023 (DPDP Act).",
      "Business KYC & Document Verification": "Business and document details are checked with authorised government or licensed verification sources, for example GST and PAN verification, to confirm the business is genuine.",
      "Representative Identity Data": "Identity details of the authorised representative are used only to verify authority and are handled as described in the Identity Verification Consent. Full identity numbers are not stored in readable form.",
      "Sharing with Drivers & Partners": "Relevant details are shared with drivers, owners and shippers you work with and with service providers who act on our instructions. Data may be disclosed to authorities when the law requires. We do not sell personal data.",
      "Data Retention": "Data is kept only as long as needed for the purpose or as required by law (for example tax and audit rules), then erased or anonymised.",
      "Your Rights": "Under the DPDP Act, 2023 individuals may access, correct, erase data, withdraw consent, nominate another person and seek grievance redressal, and may approach the Data Protection Board of India after using our grievance process.",
      "Security": "We use reasonable safeguards such as encryption in transit and access controls, and will notify affected persons and the Data Protection Board of India of a personal data breach as required by law.",
      "Grievance Officer & Contact": "Complaints may be sent to our Grievance Officer through the Call Us option, as required by the IT Act, 2000, the IT (Intermediary Guidelines) Rules, 2021 and the DPDP Act, 2023. We acknowledge within 24 hours and aim to resolve within 15 days."
    },
    coDeclaration: {
      "Accuracy of Company Information": "I declare that all company information provided is true, correct and complete to the best of my knowledge. Giving false information may lead to rejection or termination and action under applicable law.",
      "Authority to Register the Company": "I confirm that I am authorised by the Company (as owner, partner, director or authorised signatory) to register it and accept these terms on its behalf.",
      "Validity of Uploaded Documents": "I confirm that the documents uploaded are genuine, valid, belong to the Company and have not been forged or altered.",
      "Obligation to Update Changes": "I will promptly update Wheeltrack about changes to the Company’s details, authorised persons or documents, such as a change of GSTIN, address or ownership."
    },
    coIdentity: {
      "Purpose of Identity Verification": "I voluntarily consent to verification of my identity as the Company’s authorised representative, only to confirm my authority during registration.",
      "Information Received from the Verification Provider": "Wheeltrack receives only the details returned by the authorised verification provider for this purpose, such as name, date of birth and verification status.",
      "Storage & Masking of Identity Numbers": "Full identity numbers, including Aadhaar, are not stored in readable form. Only masked values and verified details are kept, protected as required by law, including the Aadhaar Act, 2016 where Aadhaar is used.",
      "Voluntary Consent & Alternatives": "Verification is voluntary. If I do not wish to use a particular method, I can use another accepted verification option, and I may withdraw consent later, subject to records that must be kept by law."
    },
    coCommunication: COMMS
  };
})();
